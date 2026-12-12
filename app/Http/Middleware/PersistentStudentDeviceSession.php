<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Student;
use App\Models\SystemUser;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class PersistentStudentDeviceSession
{
    const COOKIE_NAME = 'ics_device_auth_token';
    const INACTIVITY_TIMEOUT_MINUTES = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $now = now()->timestamp;

        if ($request->session()->has('student_user')) {
            $lastActivity = $request->session()->get('student_last_activity', $now);
            $minutesInactive = ($now - $lastActivity) / 60;
            $sessionStudent = $request->session()->get('student_user');

            // A restored session is valid only when it came from a verified OnePass login.
            if (is_array($sessionStudent) && ($sessionStudent['onepass_authenticated'] ?? false) !== true) {
                $request->session()->forget(['student_user', 'student_last_activity', 'admin_audit_logged']);
                cookie()->queue(cookie()->forget(self::COOKIE_NAME));
            }

            if ($minutesInactive >= self::INACTIVITY_TIMEOUT_MINUTES) {
                $request->session()->forget(['student_user', 'student_last_activity', 'admin_audit_logged']);
                cookie()->queue(cookie()->forget(self::COOKIE_NAME));
            } else {
                $request->session()->put('student_last_activity', $now);
                $studentUser = $request->session()->get('student_user');

                // Re-check moderation on every request so a ban takes effect immediately.
                if (is_array($studentUser) && ($studentUser['role'] ?? 'Student') !== 'Admin') {
                    $identifier = $studentUser['student_id'] ?? null;
                    if ($identifier) {
                        $liveStudent = Student::where('student_id', $identifier)->first();

                        if ($liveStudent) {
                            if ($liveStudent->isBanned()) {
                                $request->session()->forget(['student_user', 'student_last_activity', 'admin_audit_logged']);
                                cookie()->queue(cookie()->forget(self::COOKIE_NAME));
                                return $next($request);
                            }

                            $liveStatus = $liveStudent->status ?: 'Pending';
                            if ($liveStatus === 'Snoozed' && !$liveStudent->isSnoozed()) {
                                $liveStatus = 'Enrolled';
                            }

                            $studentUser['status'] = $liveStatus;
                            $studentUser['snoozed_until'] = $liveStudent->snoozed_until
                                ? $liveStudent->snoozed_until->toDateTimeString()
                                : null;
                            $request->session()->put('student_user', $studentUser);
                        }
                    }
                }

                if (is_array($studentUser)) {
                    $this->queueDeviceCookie($studentUser, $now);
                }
            }
        } else {
            $deviceToken = $request->cookie(self::COOKIE_NAME);
            if ($deviceToken) {
                try {
                    $payload = json_decode(Crypt::decryptString($deviceToken), true);
                    if (is_array($payload) && !empty($payload['identifier'])) {
                        $tokenTimestamp = $payload['timestamp'] ?? 0;
                        $minutesInactive = ($now - $tokenTimestamp) / 60;

                        $onepassVerified = ($payload['onepass_authenticated'] ?? false) === true;

                        if (!$onepassVerified) {
                            cookie()->queue(cookie()->forget(self::COOKIE_NAME));
                        } elseif ($minutesInactive < self::INACTIVITY_TIMEOUT_MINUTES) {
                            $identifier = $payload['identifier'];

                            $student = Student::where('student_id', $identifier)
                                ->orderByRaw("CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 0 ELSE 1 END")
                                ->first();

                            if ($student) {
                                if ($student->isBanned()) {
                                    cookie()->queue(cookie()->forget(self::COOKIE_NAME));
                                    return $next($request);
                                }

                                $profile = $student->toProfileArray();
                                if (($profile['status'] ?? '') === 'Snoozed' && !$student->isSnoozed()) {
                                    $profile['status'] = 'Enrolled';
                                }
                                $profile['onepass_authenticated'] = true;
                                $request->session()->put('student_user', $profile);
                                $request->session()->put('student_last_activity', $now);
                                $this->queueDeviceCookie($profile, $now);
                            } else {
                                $sysUser = SystemUser::where('user_code', $identifier)->first();

                                if ($sysUser && $sysUser->status === 'Active') {
                                    $profile = [
                                        'name'         => $sysUser->name,
                                        'student_id'   => $sysUser->user_code,
                                        'email'        => $sysUser->email,
                                        'role'         => $sysUser->role,
                                        'status'       => 'Enrolled',
                                        'department'   => 'Integrated Computer Society (ICS)',
                                        'section'      => 'Faculty/Admin',
                                        'year_level'   => 'Admin',
                                        'initials'     => strtoupper(substr($sysUser->name, 0, 2)),
                                        'verified_at'  => now()->toDateTimeString(),
                                        'provider'     => 'ICS System Admin',
                                        'onepass_authenticated' => true,
                                    ];
                                    $request->session()->put('student_user', $profile);
                                    $request->session()->put('student_last_activity', $now);
                                    $this->queueDeviceCookie($profile, $now);
                                }
                            }
                        } else {
                            cookie()->queue(cookie()->forget(self::COOKIE_NAME));
                        }
                    }
                } catch (\Throwable $e) {
                    cookie()->queue(cookie()->forget(self::COOKIE_NAME));
                }
            }
        }

        return $next($request);
    }

    protected function queueDeviceCookie($user, $timestamp)
    {
        if (empty($user)) return;
        $identifier = $user['student_id'] ?? $user['email'] ?? null;
        if (!$identifier) return;

        $payload = json_encode([
            'identifier' => $identifier,
            'timestamp'  => $timestamp,
            'onepass_authenticated' => (($user['onepass_authenticated'] ?? false) === true),
        ]);

        $encrypted = Crypt::encryptString($payload);

        cookie()->queue(cookie(
            self::COOKIE_NAME,
            $encrypted,
            self::INACTIVITY_TIMEOUT_MINUTES,
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'lax'
        ));
    }
}
