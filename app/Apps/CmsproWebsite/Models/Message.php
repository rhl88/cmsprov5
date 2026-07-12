<?php

namespace App\Apps\CmsproWebsite\Models;

use App\Models\BaseModel;

class Message extends BaseModel
{
    protected $table = 'app_cmspro_website_messages';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'email', 'phone', 'subject', 'content',
        'is_read', 'status',
    ];

    /**
     * 标记为已读
     */
    public function markAsRead(): void
    {
        $this->update(['is_read' => 1]);
    }

    /**
     * 标记为已处理
     */
    public function markAsProcessed(): void
    {
        $this->update(['status' => 1, 'is_read' => 1]);
    }

    /**
     * 未读消息
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', 0);
    }
}
