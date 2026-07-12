<?php

namespace App\Apps\CmsproDeepseek2api\Models;

use App\Models\BaseModel;

/**
 * DeepSeek 调用日志模型
 *
 * 记录每一次代理 API 调用的请求、响应与耗时信息，用于监控和排查。
 */
class Log extends BaseModel
{
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $table = 'app_cmspro_deepseek2api_logs';

    protected $fillable = [
        'request_id',
        'model',
        'is_stream',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'duration_ms',
        'status',
        'error_message',
        'client_ip',
    ];

    protected $casts = [
        'is_stream' => 'integer',
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens' => 'integer',
        'duration_ms' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
