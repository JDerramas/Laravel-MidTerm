<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityLog;

class StudentAuthController extends Controller
{
    public function logout(Request $request)
    {
        $stu = session('student_user');
        if ($stu) {
            try {
                ActivityLog::record('LOGOUT', 'Student [' . $stu['name'] . ' (' . $stu['student_id'] . ')] signed out.', $stu['student_id'], $stu['name'], 'Student Store');
            } catch (\Throwable $e) {}
        }

        cookie()->queue(cookie()->forget(\App\Http\Middleware\PersistentStudentDeviceSession::COOKIE_NAME));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Student session signed out successfully.']);
        }

        return redirect()->route('home')->with('info', 'You have been signed out.');
    }

    public function current(Request $request)
    {
        $stu = session('student_user');
        $authenticated = is_array($stu) && ($stu['onepass_authenticated'] ?? false) === true && !empty($stu['student_id']);

        $safeUser = null;
        if ($authenticated) {
            $safeUser = [
                'student_id'    => $stu['student_id'] ?? null,
                'name'          => $stu['name'] ?? null,
                'email'         => $stu['email'] ?? null,
                'department'    => $stu['department'] ?? null,
                'section'       => $stu['section'] ?? null,
                'year_level'    => $stu['year_level'] ?? null,
                'contact'       => $stu['contact'] ?? null,
                'avatar'        => $stu['avatar'] ?? null,
                'status'        => $stu['status'] ?? null,
                'initials'      => $stu['initials'] ?? null,
                'provider'      => $stu['provider'] ?? null,
                'verified_at'   => $stu['verified_at'] ?? null,
            ];
        }

        return response()->json([
            'authenticated' => $authenticated,
            'user'          => $safeUser,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }
}