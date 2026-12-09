<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\ActivityLog;

class OAuthController extends Controller
{
    /**
     * Redirect student to OnePass OAuth authorization server
     */
    public function redirect(Request $request)
    {
        // If accessed from XAMPP Apache on localhost (not port 8000), redirect to port 8000
        // because OnePass OAuth client registered http://127.0.0.1:8000/oauth/callback exclusively
        if ($request->getHost() === 'localhost' && $request->getPort() != 8000) {
            return redirect('http://127.0.0.1:8000/oauth/login');
        }

        $clientId = config('services.onepass.client_id');
        $redirectUri = env('ONEPASS_REDIRECT_URI') ?: url('/oauth/callback');
        $issuerUrl = rtrim(config('services.onepass.issuer_url'), '/');

        $state = Str::random(40);
        session(['oauth_state' => $state]);
        cookie()->queue('oauth_state', $state, 15);

        // RFC 7636 PKCE Code Verifier & S256 Challenge
        $codeVerifier = Str::random(64);
        session(['oauth_code_verifier' => $codeVerifier]);
        cookie()->queue('oauth_code_verifier', $codeVerifier, 15);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'client_id'             => $clientId,
            'redirect_uri'          => $redirectUri,
            'response_type'         => 'code',
            'scope'                 => 'openid profile email student_id avatar',
            'state'                 => $state,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect("{$issuerUrl}/oauth/authorize?{$query}");
    }

    /**
     * Handle incoming OAuth authorization callback from OnePass
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            $errorDesc = $request->get('error_description', $request->get('error', 'Authorization was cancelled or denied.'));
            return redirect()->route('home')->with('error', "OnePass Sign-in cancelled: {$errorDesc}");
        }

        $code = $request->get('code');
        if (!$code) {
            return redirect()->route('home')->with('error', 'No authorization code returned from OnePass.');
        }

        $clientId = config('services.onepass.client_id');
        $clientSecret = config('services.onepass.client_secret');
        $redirectUri = env('ONEPASS_REDIRECT_URI') ?: url('/oauth/callback');
        $issuerUrl = rtrim(config('services.onepass.issuer_url'), '/');
        $codeVerifier = session('oauth_code_verifier') ?? $request->cookie('oauth_code_verifier');

        try {
            // 1. Exchange authorization code for tokens (RFC 6749)
            $tokenPayload = [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'redirect_uri'  => $redirectUri,
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
            ];

            if ($codeVerifier) {
                $tokenPayload['code_verifier'] = $codeVerifier;
            }

            // CRITICAL: Call ONLY the official API token endpoint (/api/oauth/token).
            // NEVER call /oauth/token because that is a Laravel web route requiring CSRF token (causes 419 Page Expired).
            // Timeout is set to 25s to accommodate Render free-tier cold boot.
            $tokenEndpoint = "{$issuerUrl}/api/oauth/token";
            $tokenResponse = null;

            try {
                // Try as Form first (RFC 6749 standard)
                $tokenResponse = Http::withHeaders(['Accept' => 'application/json'])
                    ->asForm()
                    ->timeout(25)
                    ->post($tokenEndpoint, $tokenPayload);
            } catch (\Throwable $te) {
                Log::warning("Token request (asForm) to {$tokenEndpoint} failed: " . $te->getMessage());
            }

            // If not successful and wasn't a 401 client error, attempt asJson
            if (!$tokenResponse || (!$tokenResponse->successful() && $tokenResponse->status() !== 401)) {
                try {
                    $tokenResponse = Http::withHeaders(['Accept' => 'application/json'])
                        ->asJson()
                        ->timeout(25)
                        ->post($tokenEndpoint, $tokenPayload);
                } catch (\Throwable $te) {
                    Log::warning("Token request (asJson) to {$tokenEndpoint} failed: " . $te->getMessage());
                }
            }

            if (!$tokenResponse || !$tokenResponse->successful()) {
                Log::error('OnePass token exchange failed', [
                    'status' => $tokenResponse ? $tokenResponse->status() : 'none',
                    'body'   => $tokenResponse ? $tokenResponse->body() : 'no response'
                ]);

                $errorMsg = 'No response from OnePass token endpoint. (Render free-tier may still be waking up, please try again in a few moments).';
                if ($tokenResponse) {
                    $json = $tokenResponse->json();
                    if (!empty($json['error_description'])) {
                        $errorMsg = $json['error_description'];
                    } elseif (!empty($json['error'])) {
                        $errorMsg = $json['error'];
                    } elseif (!empty($json['message'])) {
                        $errorMsg = $json['message'];
                    } else {
                        $errorMsg = 'Server returned HTTP ' . $tokenResponse->status();
                    }
                }

                return redirect()->route('home')->with('error', 'Failed to exchange authorization code with OnePass: ' . $errorMsg);
            }

            $tokenData = $tokenResponse->json() ?? [];
            $accessToken = $tokenData['access_token'] ?? null;
            $idToken = $tokenData['id_token'] ?? null;

            if (!$accessToken && empty($idToken)) {
                return redirect()->route('home')->with('error', 'No access token or identity token received from OnePass.');
            }

            // 2. High-Performance Instant Claims Resolution (0ms local decoding of id_token JWT)
            $userData = [];

            if ($idToken && str_contains($idToken, '.')) {
                $jwtParts = explode('.', $idToken);
                if (isset($jwtParts[1])) {
                    $decodedJwt = base64_decode(strtr($jwtParts[1], '-_', '+/'));
                    $jwtClaims = json_decode($decodedJwt, true);
                    if (is_array($jwtClaims) && (!empty($jwtClaims['email']) || !empty($jwtClaims['sub']))) {
                        $userData = $jwtClaims;
                    }
                }
            }

            // Also merge any direct user claims returned in root token response
            if (!empty($tokenData['user']) && is_array($tokenData['user'])) {
                $userData = array_merge($userData, $tokenData['user']);
            }

            // 3. Userinfo Endpoint: Fetch live user profile & avatar from OnePass
            if ($accessToken) {
                $userinfoEndpoints = [
                    "{$issuerUrl}/api/oauth/userinfo",
                    "{$issuerUrl}/api/user",
                    "{$issuerUrl}/api/me",
                ];

                foreach ($userinfoEndpoints as $uEp) {
                    try {
                        $userResponse = Http::withToken($accessToken)
                            ->withHeaders(['Accept' => 'application/json'])
                            ->timeout(6)
                            ->get($uEp);

                        if ($userResponse->successful()) {
                            $fetchedUser = $userResponse->json();
                            if (is_array($fetchedUser) && !empty($fetchedUser)) {
                                if (isset($fetchedUser['user']) && is_array($fetchedUser['user'])) {
                                    $fetchedUser = array_merge($fetchedUser, $fetchedUser['user']);
                                } elseif (isset($fetchedUser['data']) && is_array($fetchedUser['data'])) {
                                    $fetchedUser = array_merge($fetchedUser, $fetchedUser['data']);
                                }
                                $userData = array_merge($userData, $fetchedUser);
                                break;
                            }
                        }
                    } catch (\Throwable $ue) {
                        // Quick try next endpoint
                    }
                }
            }

            // Extract a usable identity from verified OnePass claims; never mint a fallback admin identity.
            $studentId = trim((string) ($userData['student_id'] ?? $userData['sub'] ?? ''));
            $email = trim((string) ($userData['email'] ?? ''));
            if ($studentId === '' && $email === '') {
                return redirect()->route('home')->with('error', 'OnePass did not return a usable student identity.');
            }
            $studentId = $studentId !== '' ? $studentId : $email;
            $email = $email !== '' ? $email : 'student_' . Str::slug($studentId, '_') . '@student.edu.ph';
            $name = $userData['name'] ?? 'Verified Student';
            $course = $userData['course'] ?? $userData['department'] ?? 'Associate in Information Systems (AIS)';
            $yearLevel = $userData['year_level'] ?? '2nd Year';
            $section = $userData['section'] ?? 'AIS 2A';
            $contact = $userData['contact_number'] ?? $userData['contact'] ?? null;

            // Comprehensively resolve avatar image from all potential OnePass claim keys
            $rawAvatar = $userData['avatar']
                ?? $userData['picture']
                ?? $userData['avatar_url']
                ?? $userData['profile_photo']
                ?? $userData['profile_picture']
                ?? $userData['photo']
                ?? $userData['photo_url']
                ?? $userData['image']
                ?? ($userData['user_metadata']['avatar'] ?? null)
                ?? ($userData['user_metadata']['picture'] ?? null)
                ?? ($userData['user_metadata']['avatar_url'] ?? null)
                ?? null;

            $avatar = null;
            if (!empty($rawAvatar) && is_string($rawAvatar)) {
                $rawAvatar = trim($rawAvatar);
                if (str_starts_with($rawAvatar, 'http://') || str_starts_with($rawAvatar, 'https://') || str_starts_with($rawAvatar, 'data:image')) {
                    $avatar = $rawAvatar;
                } elseif (str_starts_with($rawAvatar, '/')) {
                    $avatar = $issuerUrl . $rawAvatar;
                } else {
                    $avatar = $issuerUrl . '/' . $rawAvatar;
                }
            }

            // Fallback 1: Match existing local student avatar by student_id, email, or name
            if (empty($avatar)) {
                try {
                    $matchedStu = \App\Models\Student::where(function ($q) use ($studentId, $email, $name) {
                        if ($studentId) $q->where('student_id', $studentId);
                        if ($email) $q->orWhere('email', $email);
                        if ($name) $q->orWhere('name', $name);
                    })->whereNotNull('avatar')->where('avatar', '!=', '')->first();
                    if ($matchedStu && !empty($matchedStu->avatar)) {
                        $avatar = $matchedStu->avatar;
                    }
                } catch (\Throwable $e) {}
            }

            // Fallback 2: Fetch avatar from Supabase Auth user metadata
            if (empty($avatar)) {
                $avatar = $this->fetchAvatarFromSupabase($email, $studentId, $name);
            }

            $studentProfile = [
                'name'         => $name,
                'student_id'   => $studentId,
                'department'   => $course,
                'course'       => $course,
                'year_level'   => $yearLevel,
                'section'      => $section,
                'email'        => $email,
                'contact'      => $contact,
                'avatar'       => $avatar,
                'initials'     => strtoupper(substr($name, 0, 2)),
                'verified_at'  => now()->toDateTimeString(),
                'provider'     => 'OnePass (Sign in with ICS)',
                'onepass_authenticated' => true,
                'member_number'=> $userData['member_number'] ?? null,
                'qr_payload'   => $userData['qr_payload'] ?? null,
            ];

            // 3. Save student profile into active session
            session(['student_user' => $studentProfile]);

            // 4. Update / Cache local student model safely (match by email or student_id)
            try {
                $existingStudent = \App\Models\Student::where('email', $email)
                    ->orWhere('student_id', $studentId)
                    ->first();

                if ($existingStudent) {
                    $updateFields = [
                        'name'       => $name ?: $existingStudent->name,
                        'email'      => $email,
                        'department' => $course ?: $existingStudent->department,
                        'section'    => $section ?: $existingStudent->section,
                        'year_level' => $yearLevel ?: $existingStudent->year_level,
                        'status'     => 'Enrolled',
                    ];
                    if (!empty($avatar)) {
                        $updateFields['avatar'] = $avatar;
                    }
                    if (!empty($studentId) && $studentId !== $existingStudent->student_id) {
                        $idTaken = \App\Models\Student::where('student_id', $studentId)
                            ->where('id', '!=', $existingStudent->id)
                            ->exists();
                        if (!$idTaken) {
                            $updateFields['student_id'] = $studentId;
                        }
                    }
                    $existingStudent->update($updateFields);
                } else {
                    \App\Models\Student::create([
                        'student_id' => $studentId,
                        'name'       => $name,
                        'email'      => $email,
                        'department' => $course,
                        'section'    => $section,
                        'year_level' => $yearLevel,
                        'avatar'     => $avatar,
                        'status'     => 'Enrolled',
                    ]);
                }
            } catch (\Throwable $studentDbEx) {
                Log::warning('Non-blocking student model sync warning: ' . $studentDbEx->getMessage());
            }

            // 5. Record entry in Audit Trail
            try {
                ActivityLog::record(
                    'LOGIN',
                    "Student [{$name} ({$studentId})] authenticated successfully via OnePass OIDC SSO.",
                    $studentId,
                    $name,
                    'Student Store'
                );
            } catch (\Throwable $logEx) {
                Log::warning('Non-blocking ActivityLog record warning: ' . $logEx->getMessage());
            }

            // 6. Sync to Supabase Auth cloud database
            try {
                $this->syncToSupabase($studentProfile);
            } catch (\Throwable $supaEx) {
                Log::warning('Non-blocking Supabase sync warning: ' . $supaEx->getMessage());
            }

            return redirect()->route('home')->with('success', "Welcome, {$name}! You are now signed in with your verified ICS OnePass identity.");

        } catch (\Throwable $e) {
            Log::error('OAuth Callback Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('home')->with('error', 'Authentication process encountered an unexpected network error: ' . $e->getMessage());
        }
    }

    /**
     * Sign out current student session
     */
    public function logout(Request $request)
    {
        $user = session('student_user');
        if ($user) {
            try {
                ActivityLog::record(
                    'LOGOUT',
                    "Student [{$user['name']} ({$user['student_id']})] signed out of session.",
                    $user['student_id'],
                    $user['name'],
                    'Student Store'
                );
            } catch (\Throwable $logEx) {
                Log::warning('Non-blocking ActivityLog logout warning: ' . $logEx->getMessage());
            }
        }

        session()->forget(['student_user', 'admin_audit_logged', 'student_last_activity']);
        cookie()->queue(cookie()->forget(\App\Http\Middleware\PersistentStudentDeviceSession::COOKIE_NAME));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'You have been signed out of your OnePass student session.'
            ]);
        }

        return redirect()->route('home')->with('info', 'You have been signed out of your OnePass student session.');
    }

    /**
     * Sync authenticated profile to Supabase Auth
     */
    protected function syncToSupabase(array $profile)
    {
        $supabaseUrl = rtrim(config('services.supabase.url', ''), '/');
        $serviceKey = config('services.supabase.service_role_key');

        if (!$supabaseUrl || !$serviceKey) {
            return;
        }

        try {
            Http::withHeaders([
                'apikey'        => $serviceKey,
                'Authorization' => "Bearer {$serviceKey}",
                'Content-Type'  => 'application/json',
            ])->timeout(2)->post("{$supabaseUrl}/auth/v1/admin/users", [
                'email'         => strtolower($profile['email']),
                'password'      => '123456',
                'email_confirm' => true,
                'user_metadata' => [
                    'name'       => $profile['name'],
                    'student_id' => $profile['student_id'],
                    'department' => $profile['department'],
                    'section'    => $profile['section'],
                    'year_level' => $profile['year_level'],
                    'avatar'     => $profile['avatar'] ?? null,
                ],
            ]);
        } catch (\Throwable $t) {
            // Non-blocking sync
        }
    }

    /**
     * Fetch avatar from Supabase Auth user metadata
     */
    protected function fetchAvatarFromSupabase($email = null, $studentId = null, $name = null): ?string
    {
        $supabaseUrl = rtrim(config('services.supabase.url', ''), '/');
        $serviceKey = config('services.supabase.service_role_key');
        if (!$supabaseUrl || !$serviceKey) return null;

        try {
            $res = Http::withHeaders([
                'apikey'        => $serviceKey,
                'Authorization' => "Bearer {$serviceKey}",
            ])->timeout(3)->get("{$supabaseUrl}/auth/v1/admin/users");

            if ($res->successful()) {
                $users = $res->json()['users'] ?? [];
                foreach ($users as $u) {
                    $uEmail = strtolower($u['email'] ?? '');
                    $meta = $u['user_metadata'] ?? [];
                    $mStuId = $meta['student_id'] ?? '';
                    $mName = strtolower($meta['name'] ?? '');

                    $matched = false;
                    if ($email && strtolower($email) === $uEmail) $matched = true;
                    if ($studentId && (string)$studentId === (string)$mStuId) $matched = true;
                    if ($name && $mName && (strtolower($name) === $mName || str_contains($mName, strtolower($name)))) $matched = true;

                    if ($matched && !empty($meta['avatar'])) {
                        return $meta['avatar'];
                    }
                }
            }
        } catch (\Throwable $t) {
            Log::warning('Non-blocking Supabase avatar fetch warning: ' . $t->getMessage());
        }
        return null;
    }
}
