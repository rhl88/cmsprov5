<?php

namespace App\Apps\Versionsvr\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class SystemVersion extends BaseModel
{
    protected $table = 'app_versionsvr_version';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'from_version',
        'to_version',
        'build',
        'changelog',
        'require_php',
        'require_cmspro',
        'package_path',
        'package_size',
        'checksum',
        'program_package_path',
        'program_package_size',
        'status',
        'operator_id',
    ];

    protected $casts = [
        'status' => Status::class,
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public static function getLatestPublished(): ?self
    {
        $records = static::where('status', 1)->get();

        return $records->sortByDesc(function ($item) {
            return version_compare($item->to_version, '0.0.0', '>=') ? $item->to_version : '0.0.0';
        }, SORT_STRING)->first();
    }

    public static function calculateUpgradePath(string $from, string $to): array
    {
        $steps = [];
        $current = $from;

        while (version_compare($current, $to, '<')) {
            $next = static::where('from_version', $current)
                ->where('status', 1)
                ->orderBy('to_version', 'asc')
                ->first();

            if (!$next) {
                break;
            }

            $steps[] = $next;
            $current = $next->to_version;
        }

        return $steps;
    }
}
