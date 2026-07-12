<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;

class IpWhitelist extends BaseModel
{
    protected $table = 'app_unilogin_ip_whitelist';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'ip_address',
        'reason',
        'added_by',
        'is_cidr',
        'status',
    ];

    protected $casts = [
        'is_cidr' => 'integer',
        'status' => 'integer',
    ];

    public function isActive(): bool
    {
        return $this->status === 1;
    }

    public function matchesIp(string $ip): bool
    {
        if (!$this->is_cidr) {
            return $this->ip_address === $ip;
        }

        $ipLong = ip2long($ip);
        if ($ipLong === false) {
            return false;
        }

        [$subnet, $mask] = explode('/', $this->ip_address);
        $subnetLong = ip2long($subnet);
        if ($subnetLong === false) {
            return false;
        }

        $mask = (int) $mask;
        $maskLong = -1 << (32 - $mask);

        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }
}
