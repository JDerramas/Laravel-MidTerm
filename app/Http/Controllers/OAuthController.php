<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\SystemUser;

class OAuthController extends Controller
{
    /**
     * Redirect student to OnePass OAuth authorization server
     * (Temporary local DB fallback active while external OnePass is down — pass ?provider=onepass to use live OnePass).
     */
    public function redirect(Request $request)
    {
        if ($request->query('provider') !== 'onepass') {
            $dbAdmins = SystemUser::where('status', 'Active')->orderBy('id', 'asc')->get()
                ->filter(fn (SystemUser $u) => $u->isAdminRole())
                ->map(fn (SystemUser $u) => [
                    'name'  => $u->name,
                    'email' => strtolower(trim((string) $u->email)),
                    'role'  => $u->role ?: 'Admin',
                ])
                ->values();

            foreach (SystemUser::DEFAULT_ADMIN_EMAILS as $defaultEmail) {
                $clean = strtolower(trim($defaultEmail));
                if (!$dbAdmins->contains(fn ($a) => $a['email'] === $clean)) {
                    $dbAdmins->push([
                        'name'  => 'E. Bula',
                        'email' => $clean,
                        'role'  => 'Admin',
                    ]);
                }
            }

            $adminEmails = $dbAdmins->pluck('email')->all();
            $students = Student::orderBy('name', 'asc')->get()
                ->filter(fn (Student $s) => !in_array(strtolower(trim((string) $s->email)), $adminEmails, true))
                ->values();

            return view('local_login', [
                'admins'   => $dbAdmins,
                'students' => $students,
                'intended' => (string) $request->query('intended', ''),
            ]);
        }

        $clientId = config('services.onepass.client_id');
        $clientSecret = config('services.onepass.client_secret');
        $redirectUri = config('services.onepass.redirect_uri') ?: url('/oauth/callback');
        $issuerUrl = rtrim(config('services.onepass.issuer_url'), '/');

        // Fail closed with a clear local message instead of sending a request
        // with an empty client_id, which OnePass renders as a raw invalid_client page.
        if (empty($clientId) || empty($clientSecret)) {
            Log::error('OnePass OAuth client is not configured on this server. Set ONEPASS_CLIENT_ID and ONEPASS_CLIENT_SECRET.');
            return redirect()->route('home')->with('error', 'OnePass sign-in is not configured on this server. Please contact the ICS council.');
        }

        $state = Str::random(40);
        session(['oauth_state' => $state]);

        // RFC 7636 PKCE Code Verifier & S256 Challenge
        $codeVerifier = Str::random(64);
        session(['oauth_code_verifier' => $codeVerifier]);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'client_id'             => $clientId,
            'redirect_uri'          => $redirectUri,
            'response_type'         => 'code',
            'scope'                 => 'openid profile email student_id',
            'state'                 => $state,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect($issuerUrl . '/oauth/authorize?' . $query);
    }

    /**
     * shortcut: temporary local DB login fallback while external OnePass is down; revert when user says "back"
     */
    public function localLogin(Request $request)
    {
        $validated = $request->validate([
            'identifier' => 'required|string|max:160',
            'intended'   => 'nullable|string|max:32',
        ]);

        $raw = trim($validated['identifier']);
        $lower = strtolower($raw);
        $isEmail = str_contains($lower, '@');
        $normalizedCode = $isEmail ? '' : Student::normalizeStudentNumber($raw);

        $isAdmin = SystemUser::findActiveAdmin($isEmail ? $lower : null, $isEmail ? null : $normalizedCode);
        if (!$isAdmin && !$isEmail) {
            $isAdmin = SystemUser::findActiveAdmin(null, $raw);
        }

        $existingStudent = Student::where(function ($q) use ($lower, $raw, $normalizedCode, $isEmail) {
            if ($isEmail) {
                $q->whereRaw('LOWER(TRIM(email)) = ?', [$lower]);
            } else {
                $q->where('student_id', $normalizedCode)
                  ->orWhere('student_id', $raw);
            }
        })->first();

        if ($isAdmin && !$existingStudent && !empty($isAdmin->email)) {
            $existingStudent = Student::whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($isAdmin->email))])->first();
        }

        if (!$isAdmin && !$existingStudent) {
            $derivedEmail = $isEmail ? $lower : strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $normalizedCode ?: $raw)) . '@navotaspolytechniccollege.edu.ph';
            $derivedId = $normalizedCode;
            if ($derivedId === '' && preg_match('/(\d{4,})@/', $derivedEmail, $m)) {
                $derivedId = $m[1];
            }
            if ($derivedId === '') {
                $derivedId = 'STU-' . strtoupper(substr(md5($derivedEmail), 0, 6));
            }
            $localPart = explode('@', $derivedEmail)[0];
            $derivedName = ucwords(trim(preg_replace('/[\d._-]+/', ' ', $localPart))) ?: 'ICS Student';

            $existingStudent = Student::create([
                'student_id' => $derivedId,
                'name'       => $derivedName,
                'email'      => $derivedEmail,
                'department' => 'Associate in Information Systems (AIS)',
                'section'    => '2A',
                'year_level' => '2nd Year',
                'status'     => 'Enrolled',
            ]);
        }

        $accountStatus = 'Enrolled';
        if ($isAdmin) {
            $accountStatus = 'Enrolled';
        } elseif ($existingStudent) {
            $accountStatus = $existingStudent->status ?: 'Pending';
            if ($accountStatus === 'Snoozed' && !$existingStudent->isSnoozed()) {
                $accountStatus = 'Enrolled';
                $existingStudent->status = 'Enrolled';
                $existingStudent->snoozed_until = null;
                $existingStudent->save();
            }
        }

        if ($accountStatus === 'Banned') {
            return redirect()->route('oauth.login')->with('error', 'This student account is currently banned. Please contact the ICS council.');
        }

        $name = $isAdmin?->name ?: ($existingStudent?->name ?: 'Verified Student');
        $email = strtolower(trim((string) ($isAdmin?->email ?: ($existingStudent?->email ?: $lower))));
        $studentId = Student::normalizeStudentNumber((string) ($existingStudent?->student_id ?: ($isAdmin?->user_code ?: $normalizedCode)));
        if ($studentId === '') {
            $studentId = '251000';
        }
        $department = $existingStudent?->department ?: ($isAdmin?->department ?: 'Associate in Information Systems (AIS)');
        $yearLevel = $existingStudent?->year_level ?: '2nd Year';
        $section = $existingStudent?->section ?: '2A';
        $avatar = $existingStudent?->avatar ?: ($isAdmin?->avatar ?: null);

        $studentProfile = [
            'id'                    => $existingStudent->id ?? null,
            'name'                  => $name,
            'student_id'            => $studentId,
            'department'            => $department,
            'course'                => $department,
            'year_level'            => $yearLevel,
            'section'               => $section,
            'email'                 => $email,
            'contact'               => $existingStudent?->contact,
            'avatar'                => $avatar,
            'initials'              => strtoupper(substr($name, 0, 2)),
            'status'                => $accountStatus,
            'role'                  => $isAdmin ? ($isAdmin->role ?? 'Admin') : 'Student',
            'snoozed_until'         => $existingStudent && $existingStudent->snoozed_until ? $existingStudent->snoozed_until->toDateTimeString() : null,
            'verified_at'           => now()->toDateTimeString(),
            'provider'              => 'ICS Local Directory (OnePass Fallback)',
            'onepass_authenticated' => true,
        ];

        $request->session()->regenerate();
        session(['student_user' => $studentProfile]);
        session(['student_last_activity' => now()->timestamp]);

        if ($isAdmin) {
            session([
                'admin_authorized'    => true,
                'admin_authorized_id' => $isAdmin->id,
                'admin_user_code'     => $isAdmin->user_code,
                'admin_user_name'     => $isAdmin->name,
                'admin_user_email'    => $isAdmin->email,
                'is_admin_session'    => true,
                'admin_user'          => $isAdmin->toArray(),
            ]);
        } else {
            $request->session()->forget([
                'admin_authorized',
                'admin_authorized_id',
                'admin_user_code',
                'admin_user_name',
                'admin_user_email',
                'is_admin_session',
                'admin_user',
                'admin_audit_logged',
            ]);
        }

        try {
            ActivityLog::record(
                'LOGIN',
                'Account [' . $name . ' (' . $studentId . ')] signed in via Local Directory Fallback. Status: ' . $accountStatus . '.',
                $studentId,
                $name,
                $isAdmin ? 'Admin Console' : 'Student Store'
            );
        } catch (\Throwable $e) {}

        if ($isAdmin && ($validated['intended'] ?? '') === 'admin') {
            return redirect()->route('admin')->with('success', 'Welcome back, ' . $name . '!');
        }

        return redirect()->route('home')->with('success', 'Welcome, ' . $name . '! You are now signed in.');
    }

    /**
     * Handle incoming OAuth authorization callback from OnePass
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            $errorDesc = $request->get('error_description', $request->get('error', 'Authorization was cancelled or denied.'));
            return redirect()->route('home')->with('error', 'OnePass Sign-in cancelled: ' . $errorDesc);
        }

        $expectedState = (string) session('oauth_state');
        $returnedState = (string) $request->get('state');
        session()->forget('oauth_state');
        if ($expectedState === '' || $returnedState === '' || !hash_equals($expectedState, $returnedState)) {
            return redirect()->route('home')->with('error', 'Invalid or expired OnePass sign-in state. Please try again.');
        }

        $code = $request->get('code');
        if (!$code) {
            return redirect()->route('home')->with('error', 'No authorization code returned from OnePass.');
        }

        $clientId = config('services.onepass.client_id');
        $clientSecret = config('services.onepass.client_secret');
        $redirectUri = config('services.onepass.redirect_uri') ?: url('/oauth/callback');
        $issuerUrl = rtrim(config('services.onepass.issuer_url'), '/');
        $codeVerifier = (string) session('oauth_code_verifier');
        session()->forget('oauth_code_verifier');
        if ($codeVerifier === '') {
            return redirect()->route('home')->with('error', 'OnePass sign-in session expired. Please try again.');
        }
        if (empty($clientId) || empty($clientSecret)) {
            Log::error('OnePass OAuth client credentials are not configured.');
            return redirect()->route('home')->with('error', 'OnePass sign-in is not configured. Please contact the ICS council.');
        }

        try {
            // 1. Exchange authorization code for tokens (RFC 6749)
            $tokenPayload = [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'redirect_uri'  => $redirectUri,
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'code_verifier' => $codeVerifier,
            ];

            // CRITICAL: Call ONLY the official API token endpoint (/api/oauth/token).
            // NEVER call /oauth/token because that is a Laravel web route requiring a CSRF token.
            // Timeout is set to 25s to accommodate Render free-tier cold boot.
            $tokenEndpoint = $issuerUrl . '/api/oauth/token';
            $tokenResponse = null;

            try {
                $tokenResponse = Http::withHeaders(['Accept' => 'application/json'])
                    ->asForm()
                    ->timeout(25)
                    ->post($tokenEndpoint, $tokenPayload);
            } catch (\Throwable $te) {
                Log::warning('Token request (asForm) to ' . $tokenEndpoint . ' failed: ' . $te->getMessage());
            }

            if (!$tokenResponse || (!$tokenResponse->successful() && $tokenResponse->status() !== 401)) {
                try {
                    $tokenResponse = Http::withHeaders(['Accept' => 'application/json'])
                        ->asJson()
                        ->timeout(25)
                        ->post($tokenEndpoint, $tokenPayload);
                } catch (\Throwable $te) {
                    Log::warning('Token request (asJson) to ' . $tokenEndpoint . ' failed: ' . $te->getMessage());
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

            // 2. Resolve identity only from a trusted source.
            //    Primary: userinfo endpoint using the access token from the token exchange.
            //    Fallback: id_token with a verified HS256 signature plus iss/aud/exp checks.
            $userData = [];
            if (!empty($tokenData['user']) && is_array($tokenData['user'])) {
                $userData = $tokenData['user'];
            }

            $userinfoClaimed = false;
            if ($accessToken) {
                $userinfoEndpoints = [
                    $issuerUrl . '/api/oauth/userinfo',
                    $issuerUrl . '/oauth/userinfo',
                    $issuerUrl . '/api/user',
                    $issuerUrl . '/api/me',
                ];

                foreach ($userinfoEndpoints as $uEp) {
                    try {
                        $userResponse = Http::withToken($accessToken)
                            ->withHeaders(['Accept' => 'application/json'])
                            ->timeout(8)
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
                                $userinfoClaimed = true;
                                break;
                            }
                        }
                    } catch (\Throwable $ue) {
                        // Try the next documented userinfo path.
                    }
                }
            }

            if (!$userinfoClaimed) {
                $verifiedClaims = $this->verifyIdToken($idToken, $clientId, $clientSecret, $issuerUrl);
                if ($verifiedClaims === null) {
                    Log::error('OnePass identity could not be verified from userinfo or id_token.');
                    return redirect()->route('home')->with('error', 'OnePass sign-in could not be verified. Please try again.');
                }
                $userData = array_merge($userData, $verifiedClaims);
            }

            // Extract a usable identity from verified OnePass claims; never mint a fallback admin identity.
            // Strip leading YYYY- prefix (e.g. "2024-24603" -> "24603") so only the student number is stored.
            $rawStudentId = trim((string) ($userData['student_id'] ?? $userData['sub'] ?? ''));
            $studentId = Student::normalizeStudentNumber($rawStudentId);
            $email = strtolower(trim((string) ($userData['email'] ?? '')));
            if ($studentId === '') {
                return redirect()->route('home')->with('error', 'OnePass did not return a usable student identity.');
            }
            if (!preg_match('/^[A-Za-z0-9._-]{4,64}$/', $studentId)) {
                return redirect()->route('home')->with('error', 'OnePass returned an unsupported student identifier.');
            }
            if ($email === '') {
                $email = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $studentId)) . '@onepass.local';
            }

            $name = trim((string) ($userData['name'] ?? 'Verified Student')) ?: 'Verified Student';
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

            // Fallback: match an existing local student avatar
            if (empty($avatar)) {
                try {
                    $matchedStu = Student::where(function ($q) use ($studentId, $email, $name) {
                        if ($studentId) $q->where('student_id', $studentId);
                        if ($email) $q->orWhere('email', $email);
                        if ($name) $q->orWhere('name', $name);
                    })->whereNotNull('avatar')->where('avatar', '!=', '')->first();
                    if ($matchedStu && !empty($matchedStu->avatar)) {
                        $avatar = $matchedStu->avatar;
                    }
                } catch (\Throwable $e) {}
            }

            // 3. Resolve the local moderation record. OnePass proves identity, not approval.
            $isAdmin = SystemUser::findActiveAdmin($email, $studentId);
            if ($isAdmin && $name !== '' && $name !== 'Verified Student' && in_array($isAdmin->name, ['E. Bula', 'ICS Admin'], true)) {
                $adminSync = ['name' => $name];
                if (!empty($course)) $adminSync['department'] = $course;
                if (!empty($avatar)) $adminSync['avatar'] = $avatar;
                $isAdmin->update($adminSync);
            }

            $existingStudent = Student::whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->orWhere('student_id', $studentId)
                ->first();

            $accountStatus = 'Enrolled';
            if ($isAdmin) {
                $accountStatus = 'Enrolled';
            } elseif ($existingStudent) {
                $accountStatus = $existingStudent->status ?: 'Pending';
                // An expired snooze is no longer an active restriction.
                if ($accountStatus === 'Snoozed' && !$existingStudent->isSnoozed()) {
                    $accountStatus = 'Enrolled';
                    $existingStudent->status = 'Enrolled';
                    $existingStudent->snoozed_until = null;
                    $existingStudent->save();
                }
            } else {
                $accountStatus = 'Pending';
            }

            if ($accountStatus === 'Banned') {
                try {
                    ActivityLog::record('LOGIN_BLOCKED', 'Banned student [' . $name . ' (' . $studentId . ')] attempted OnePass sign-in.', $studentId, $name, 'Student Store');
                } catch (\Throwable $logEx) {}
                return redirect()->route('home')->with('error', 'Your student account is currently banned. Please contact the ICS council.');
            }

            // 4. Update or create the local student record WITHOUT overriding moderation status.
            if (!$isAdmin) {
                try {
                    if ($existingStudent) {
                        $updateFields = [
                            'name'       => $name ?: $existingStudent->name,
                            'email'      => $email,
                            'department' => $course ?: $existingStudent->department,
                            'section'    => $section ?: $existingStudent->section,
                            'year_level' => $yearLevel ?: $existingStudent->year_level,
                        ];
                        if (!empty($contact)) $updateFields['contact'] = $contact;
                        if (!empty($avatar)) $updateFields['avatar'] = $avatar;
                        if ($studentId !== '' && $studentId !== $existingStudent->student_id) {
                            $idTaken = Student::where('student_id', $studentId)
                                ->where('id', '!=', $existingStudent->id)
                                ->exists();
                            if (!$idTaken) {
                                $updateFields['student_id'] = $studentId;
                            }
                        }
                        $existingStudent->update($updateFields);
                    } else {
                        $existingStudent = Student::create([
                            'student_id' => $studentId,
                            'name'       => $name,
                            'email'      => $email,
                            'department' => $course,
                            'section'    => $section,
                            'year_level' => $yearLevel,
                            'contact'    => $contact,
                            'avatar'     => $avatar,
                            'status'     => 'Pending',
                        ]);
                        $accountStatus = 'Pending';
                    }
                } catch (\Throwable $studentDbEx) {
                    Log::warning('Non-blocking student model sync warning: ' . $studentDbEx->getMessage());
                }
            }

            $studentProfile = [
                'id'           => $existingStudent->id ?? null,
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
                'status'       => $accountStatus,
                'role'         => $isAdmin ? ($isAdmin->role ?? 'Admin') : 'Student',
                'snoozed_until'=> $existingStudent && $existingStudent->snoozed_until ? $existingStudent->snoozed_until->toDateTimeString() : null,
                'verified_at'  => now()->toDateTimeString(),
                'provider'     => 'OnePass (Sign in with ICS)',
                'onepass_authenticated' => true,
                'member_number'=> $userData['member_number'] ?? null,
                'qr_payload'   => $userData['qr_payload'] ?? null,
            ];

            // 5. Save the profile only after identity and status checks pass.
            $request->session()->regenerate();
            session(['student_user' => $studentProfile]);
            session(['student_last_activity' => now()->timestamp]);

            try {
                ActivityLog::record(
                    'LOGIN',
                    'Student [' . $name . ' (' . $studentId . ')] authenticated via OnePass OIDC SSO. Local status: ' . $accountStatus . '.',
                    $studentId,
                    $name,
                    'Student Store'
                );
            } catch (\Throwable $logEx) {
                Log::warning('Non-blocking ActivityLog record warning: ' . $logEx->getMessage());
            }

            if ($accountStatus === 'Pending') {
                return redirect()->route('home')->with('info', 'OnePass verified. Your account is pending admin approval, so ordering is locked for now.');
            }
            if ($accountStatus === 'Snoozed') {
                return redirect()->route('home')->with('info', 'You are signed in, but your account is temporarily snoozed. Ordering is locked for now.');
            }

            return redirect()->route('home')->with('success', 'Welcome, ' . $name . '! You are now signed in with your verified ICS OnePass identity.');

        } catch (\Throwable $e) {
            Log::error('OAuth Callback Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->route('home')->with('error', 'Authentication process encountered an unexpected network error. Please try again.');
        }
    }

    /**
     * Verify an HS256 id_token against the configured client secret.
     * Returns validated claims, or null when the token is not trustworthy.
     */
    private function verifyIdToken($idToken, $clientId, $clientSecret, $issuerUrl): ?array
    {
        if (!is_string($idToken) || substr_count($idToken, '.') !== 2 || $clientSecret === '') {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = explode('.', $idToken);
        $decode = static function ($part) {
            $remainder = strlen($part) % 4;
            if ($remainder) {
                $part .= str_repeat('=', 4 - $remainder);
            }
            return base64_decode(strtr($part, '-_', '+/'), true);
        };

        $header = json_decode((string) $decode($headerB64), true);
        $claims = json_decode((string) $decode($payloadB64), true);
        if (!is_array($header) || !is_array($claims)) {
            return null;
        }
        if (($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        $expectedSignature = rtrim(strtr(base64_encode(hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $clientSecret, true)), '+/', '-_'), '=');
        if (!hash_equals($expectedSignature, (string) $signatureB64)) {
            return null;
        }

        if (rtrim((string) ($claims['iss'] ?? ''), '/') !== rtrim($issuerUrl, '/')) {
            return null;
        }

        $audience = $claims['aud'] ?? null;
        $audienceOk = is_array($audience)
            ? in_array($clientId, $audience, true)
            : ((string) $audience === (string) $clientId);
        if (!$audienceOk) {
            return null;
        }

        if (!isset($claims['exp']) || (int) $claims['exp'] < time()) {
            return null;
        }

        return $claims;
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
                    'Student [' . ($user['name'] ?? 'Unknown') . ' (' . ($user['student_id'] ?? 'Unknown') . ')] signed out of session.',
                    $user['student_id'] ?? null,
                    $user['name'] ?? null,
                    'Student Store'
                );
            } catch (\Throwable $logEx) {
                Log::warning('Non-blocking ActivityLog logout warning: ' . $logEx->getMessage());
            }
        }

        cookie()->queue(cookie()->forget(\App\Http\Middleware\PersistentStudentDeviceSession::COOKIE_NAME));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'You have been signed out of your OnePass student session.'
            ]);
        }

        return redirect()->route('home')->with('info', 'You have been signed out of your OnePass student session.');
    }
}