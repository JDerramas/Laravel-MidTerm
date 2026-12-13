<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class ActivityLog extends Model
{
    private const CLOUDFLARE_PROXY_CIDRS = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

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
     * Resolve the real public client IP, unwrapping Render's Cloudflare edge hops
     * only when the request arrived through a trusted proxy.
     */
    public static function resolveClientIp(?Request $request = null): ?string
    {
        $request ??= request();
        $ip = $request->ip();

        if (config('trustedproxy.render') && $request->isFromTrustedProxy()) {
            foreach (['CF-Connecting-IP', 'True-Client-IP'] as $header) {
                $candidate = trim((string) $request->header($header, ''));
                if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                    return $candidate;
                }
            }

            if ($ip && IpUtils::checkIp($ip, self::CLOUDFLARE_PROXY_CIDRS)) {
                $forwarded = array_reverse(array_map('trim', explode(',', (string) $request->header('X-Forwarded-For', ''))));
                foreach ($forwarded as $hop) {
                    if ($hop === '' || !filter_var($hop, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                        continue;
                    }
                    if (IpUtils::checkIp($hop, self::CLOUDFLARE_PROXY_CIDRS)) {
                        continue;
                    }
                    return $hop;
                }

                return null;
            }
        }

        return $ip;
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
            'ip_address' => self::resolveClientIp(),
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
