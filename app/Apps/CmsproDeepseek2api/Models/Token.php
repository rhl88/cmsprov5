<?php

namespace App\Apps\CmsproDeepseek2api\Models;

use App\Models\BaseModel;

/**
 * DeepSeek Token 模型
 *
 * 用于存储 DeepSeek 网页版登录后获取的 userToken（JWT）及其生命周期信息。
 */
class Token extends BaseModel
{
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $table = 'app_cmspro_deepseek2api_tokens';

    protected $fillable = [
        'account',
        'token',
        'expires_at',
        'is_valid',
        'last_used_at',
    ];

    protected $casts = [
        'is_valid' => 'integer',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
