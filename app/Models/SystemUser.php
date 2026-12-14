<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemUser extends Model
{
    // List of fillable attributes for system users and administrators
    protected $fillable = [
        'user_code',   // System user ID (e.g. USR-001)
        'name',        // Full name
        'email',       // Institutional email address
        'role',        // Faculty Adviser, Officer, Team Leader, Student
        'department',  // Academic department / college affiliation
        'status',      // Active or Inactive
        'avatar',      // Profile avatar initials or image URL
    ];

    /**
     * Institutional emails provisioned directly as Active Admins on first sign-in / check
     * if they do not yet have an explicit record in system_users.
     */
    public const DEFAULT_ADMIN_EMAILS = [
        'ebula251056@navotaspolytechniccollege.edu.ph',
    ];

    /**
     * Student / Student Member roles never grant Admin Console access.
     */
    public function isAdminRole(): bool
    {
        $role = strtolower(trim((string) $this->role));

        return $role !== '' && !str_contains($role, 'student');
    }

    /**
     * Find an Active, non-Student administrator record matching email or user_code.
     */
    public static function findActiveAdmin(?string $email, ?string $code = null): ?self
    {
        $cleanEmail = strtolower(trim((string) $email));
        $cleanCode = strtolower(trim((string) $code));
        if ($cleanEmail === '' && $cleanCode === '') {
            return null;
        }

        $candidates = self::where(function ($query) use ($cleanEmail, $cleanCode) {
            if ($cleanEmail !== '') {
                $query->whereRaw('LOWER(TRIM(email)) = ?', [$cleanEmail]);
            }
            if ($cleanCode !== '') {
                $query->orWhereRaw('LOWER(TRIM(user_code)) = ?', [$cleanCode]);
            }
        })->get();

        foreach ($candidates as $candidate) {
            if ($candidate->status === 'Active' && $candidate->isAdminRole()) {
                return $candidate;
            }
        }

        if ($candidates->isEmpty() && $cleanEmail !== '' && in_array($cleanEmail, self::DEFAULT_ADMIN_EMAILS, true)) {
            $derivedCode = trim((string) $code);
            if ($derivedCode === '' && preg_match('/(\d{4,})@/', $cleanEmail, $m)) {
                $derivedCode = $m[1];
            }
            if ($derivedCode === '') {
                $derivedCode = 'ADM-' . strtoupper(substr(md5($cleanEmail), 0, 6));
            }
            if (self::whereRaw('LOWER(TRIM(user_code)) = ?', [strtolower($derivedCode)])->exists()) {
                $derivedCode = $derivedCode . '-' . strtoupper(substr(md5($cleanEmail), 0, 4));
            }

            return self::create([
                'user_code'  => $derivedCode,
                'name'       => 'E. Bula',
                'email'      => $cleanEmail,
                'role'       => 'Admin',
                'department' => 'Associate in Information Systems (AIS)',
                'status'     => 'Active',
            ]);
        }

        return null;
    }
}
