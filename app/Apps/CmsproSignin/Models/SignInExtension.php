<?php

namespace App\Apps\CmsproSignin\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class SignInExtension extends BaseModel
{
    protected $table = 'app_cmspro_signin_extensions';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'config',
        'sort',
        'status',
    ];

    protected $casts = [
        'config' => 'array',
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 获取所有启用的拓展
     */
    public static function getEnabledExtensions(): array
    {
        return static::where('status', 1)
            ->orderBy('sort')
            ->get()
            ->toArray();
    }

    /**
     * 根据code获取拓展
     */
    public static function getByCode(string $code): ?self
    {
        return static::where('code', $code)->first();
    }
}
