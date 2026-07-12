<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;
use Parsedown;

class Topic extends BaseModel
{
    protected $table = 'app_cmspro_forum_topics';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['category_id', 'classification_id', 'user_id', 'title', 'content', 'view_count', 'reply_count', 'like_count', 'favorite_count', 'is_top', 'is_essence', 'is_closed', 'is_hidden', 'reward_points', 'status', 'ip_address', 'ip_province', 'ip_city', 'ip_isp', 'last_reply_time', 'last_reply_user_id'];

    protected $casts = [
        'last_reply_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 版块
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // 版块分类
    public function classification()
    {
        return $this->belongsTo(Classification::class, 'classification_id');
    }

    // 作者
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    // 回复
    public function replies()
    {
        return $this->hasMany(Reply::class, 'topic_id');
    }

    // 标签
    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'app_cmspro_forum_topic_tags', 'topic_id', 'tag_id');
    }

    // 点赞
    public function likes()
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    // 收藏
    public function favorites()
    {
        return $this->hasMany(Favorite::class, 'topic_id');
    }

    // 最后回复用户
    public function lastReplyUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'last_reply_user_id');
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
