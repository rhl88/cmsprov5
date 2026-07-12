<?php

namespace App\Apps\CmsproDeepseek2api\Models;

use App\Models\BaseModel;

/**
 * DeepSeek 会话映射模型
 *
 * 维护 OpenAI messages 前缀与 DeepSeek chat_session_id 的映射关系，
 * 以便在后续请求中复用上游网页端会话。
 */
class Session extends BaseModel
{
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $table = 'app_cmspro_deepseek2api_sessions';

    protected $fillable = [
        'session_key',
        'chat_session_id',
        'title',
        'parent_message_id',
        'model',
        'client_ip',
        'message_count',
        'expires_at',
    ];

    protected $casts = [
        'message_count' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
