<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;
use Parsedown;

class Reply extends BaseModel
{
    protected $table = 'app_cmspro_forum_replies';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['topic_id', 'user_id', 'parent_id', 'content', 'like_count', 'is_best', 'status', 'ip_address', 'ip_province', 'ip_city', 'ip_isp'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 帖子
    public function topic()
    {
        return $this->belongsTo(Topic::class, 'topic_id');
    }

    // 作者
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    // 父回复
    public function parent()
    {
        return $this->belongsTo(Reply::class, 'parent_id');
    }

    // 子回复（楼中楼）
    public function children()
    {
        return $this->hasMany(Reply::class, 'parent_id');
    }

    // 点赞
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    // 获取 Markdown 解析后的 HTML 内容（已启用安全模式，过滤危险标签和属性）
    public function getContentHtmlAttribute(): string
    {
        if (empty($this->content)) {
            return '';
        }
        if (!class_exists('Parsedown')) {
            return nl2br(e($this->content));
        }
        $parsedown = new Parsedown();
        $parsedown->setSafeMode(true);
        $parsedown->setBreaksEnabled(true);
        $html = $parsedown->text($this->content);
        // 二次净化：移除 on* 事件属性和 javascript: 协议，防止绕过安全模式的残余向量
        $html = preg_replace('/\son\w+\s*=\s*["\']?[^"\'>]*["\']?/i', '', $html);
        $html = preg_replace('/(href|src)\s*=\s*["\']?\s*javascript:/i', '$1="#"', $html);
        return $html;
    }
}
