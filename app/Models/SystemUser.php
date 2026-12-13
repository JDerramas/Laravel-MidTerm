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
        })->where('status', 'Active')->get();

        foreach ($candidates as $candidate) {
            if ($candidate->isAdminRole()) {
                return $candidate;
            }
        }

        return null;
    }
}
