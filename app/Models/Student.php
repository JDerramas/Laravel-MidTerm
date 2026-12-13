<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $table = 'students';

    protected $fillable = [
        'student_id',
        'name',
        'email',
        'department',
        'section',
        'year_level',
        'contact',
        'avatar',
        'status',
        'snoozed_until',
        'warning_count',
        'ban_reason',
        'password',
    ];

    protected $casts = [
        'snoozed_until' => 'datetime',
        'warning_count' => 'integer',
    ];

    public function isBanned(): bool
    {
        return $this->status === 'Banned';
    }

    public function isSnoozed(): bool
    {
        if ($this->status !== 'Snoozed') return false;
        if ($this->snoozed_until === null) return true;
        return $this->snoozed_until->isFuture();
    }

    /**
     * Strip leading YYYY- year prefix from OnePass student IDs (e.g. "2024-24603" -> "24603").
     */
    public static function normalizeStudentNumber(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^\d{4}-([A-Za-z0-9._-]+)$/', $trimmed, $m)) {
            return $m[1];
        }

        return $trimmed;
    }

    /**
     * Resolve the authoritative checkout record for an authenticated OnePass session.
     * Matches by student_id or email, and permits Active ICS Admin/Council accounts
     * (system_users) that intentionally skip creating a students row on OAuth login.
     */
    public static function resolveForCheckout(array $sessionStudent): ?self
    {
        $rawStudentId = trim((string) ($sessionStudent['student_id'] ?? ''));
        $studentId = self::normalizeStudentNumber($rawStudentId);
        $email = strtolower(trim((string) ($sessionStudent['email'] ?? '')));

        $student = null;
        if ($studentId !== '') {
            $student = self::where('student_id', $studentId)
                ->when($rawStudentId !== $studentId, fn ($q) => $q->orWhere('student_id', $rawStudentId))
                ->first();
        }
        if (!$student && $email !== '') {
            $student = self::whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        }

        if ($student && ($student->isBanned() || $student->status === 'Enrolled')) {
            return $student;
        }

        $activeAdmin = ($email !== '' || $studentId !== '')
            ? SystemUser::where(function ($q) use ($email, $studentId) {
                if ($email !== '') {
                    $q->whereRaw('LOWER(TRIM(email)) = ?', [$email]);
                }
                if ($studentId !== '') {
                    $q->orWhereRaw('LOWER(TRIM(user_code)) = ?', [strtolower($studentId)]);
                }
            })->where('status', 'Active')->first()
            : null;

        if ($activeAdmin) {
            return new self([
                'student_id' => $studentId !== '' ? $studentId : $activeAdmin->user_code,
                'name'       => ($student && $student->name) ? $student->name : (trim((string) ($sessionStudent['name'] ?? '')) ?: $activeAdmin->name),
                'email'      => $email !== '' ? $email : $activeAdmin->email,
                'department' => ($student && $student->department) ? $student->department : ($sessionStudent['department'] ?? 'Integrated Computer Society (ICS)'),
                'year_level' => ($student && $student->year_level) ? $student->year_level : ($sessionStudent['year_level'] ?? 'Officer'),
                'section'    => ($student && $student->section) ? $student->section : ($sessionStudent['section'] ?? 'Admin'),
                'status'     => 'Enrolled',
            ]);
        }

        return $student;
    }

    /**
     * Get 2-letter initials for avatar fallback
     */
    public function getInitialsAttribute(): string
    {
        $words = preg_split("/\s+/", trim($this->name));
        $initials = '';
        foreach ($words as $w) {
            $initials .= mb_substr($w, 0, 1);
        }
        return strtoupper(substr($initials, 0, 2)) ?: 'ST';
    }

    /**
     * Get resolved avatar with fallback to matching student accounts
     */
    public function getResolvedAvatarAttribute(): ?string
    {
        if (!empty($this->avatar)) {
            return $this->avatar;
        }

        try {
            $other = self::where(function ($q) {
                if ($this->student_id) $q->where('student_id', $this->student_id);
                if ($this->email) $q->orWhere('email', $this->email);
            })->whereNotNull('avatar')->where('avatar', '!=', '')->first();

            if ($other && !empty($other->avatar)) {
                return $other->avatar;
            }
        } catch (\Throwable $e) {}

        return null;
    }

    /**
     * Return formatted profile array suitable for session('student_user')
     */
    public function toProfileArray(): array
    {
        return [
            'id'           => $this->id,
            'student_id'   => $this->student_id,
            'name'         => $this->name,
            'email'        => $this->email,
            'department'   => $this->department,
            'course'       => $this->department,
            'section'      => $this->section,
            'year_level'   => $this->year_level,
            'contact'      => $this->contact ?? 'N/A',
            'avatar'       => $this->resolved_avatar,
            'status'       => $this->status,
            'initials'     => $this->initials,
            'verified_at'  => now()->toDateTimeString(),
            'provider'     => 'ICS Student Portal (Localhost)',
        ];
    }
}
