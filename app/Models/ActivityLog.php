<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    // Audit trail fields matching specification:
    // USER CODE | ACTION | ACTIVITY | DATE/TIMESTAMP
    protected $fillable = [
        'user_code',   // Operator identifier (e.g. USR-001 or Student ID)
        'user_name',   // Operator display name
        'action',      // Action verb: CREATE, READ, UPDATE, DELETE, LOGIN, LOGOUT
        'activity',    // Human-readable description of the performed action
        'module',      // Module category: Dashboard, Information Management, Reports, etc.
        'ip_address',  // Client IP address
    ];

    protected function ipAddress(): Attribute
    {
        $publicIp = static fn (?string $ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) ?: null;

        return Attribute::make(get: $publicIp, set: $publicIp);
    }

    /**
     * Helper method to quickly record audit log entries with automatic TiDB storage protection
     */
    public static function record($action, $activity, $userCode = '251505', $userName = 'Admin', $module = 'General')
    {
        $log = self::create([
            'user_code'  => $userCode,
            'user_name'  => $userName,
            'action'     => strtoupper($action),
            'activity'   => $activity,
            'module'     => $module,
            'ip_address' => request()->ip(),
        ]);

        // Auto-Prune TiDB Storage Protection: Keep database lean (cap at latest 500 audit entries)
        try {
            if (mt_rand(1, 10) === 1) {
                $total = self::count();
                if ($total > 500) {
                    $excessIds = self::orderBy('id', 'asc')->limit($total - 500)->pluck('id');
                    if ($excessIds->isNotEmpty()) {
                        self::whereIn('id', $excessIds)->delete();
                    }
                }
            }
        } catch (\Throwable $e) {}

        return $log;
    }
}
