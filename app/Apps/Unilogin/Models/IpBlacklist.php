<?php

namespace App\Apps\Unilogin\Models;

use Carbon\Carbon;
use App\Models\BaseModel;

class IpBlacklist extends BaseModel
{
    protected $table = 'app_unilogin_ip_blacklist';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'ip_address',
        'reason',
        'added_by',
        'auto_blocked',
        'expires_at',
        'is_cidr',
        'status',
    ];

    protected $casts = [
        'auto_blocked' => 'integer',
        'is_cidr' => 'integer',
        'status' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function isActive(): bool
    {
        if ($this->status !== 1) {
            return false;
        }

        if ($this->expires_at && Carbon::now()->isAfter($this->expires_at)) {
            return false;
        }

        return true;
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
