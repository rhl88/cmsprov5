<?php

namespace App\Apps\CmsproComment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends BaseModel
{
    protected $table = 'app_cmspro_comment_comments';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'target_type', 'target_id', 'user_id', 'nickname', 'email', 'website',
        'content', 'parent_id', 'reply_to_user_id',
        'like_count', 'dislike_count', 'reply_count',
        'ip', 'status', 'is_top', 'is_pinned',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected $appends = ['author_name', 'author_website', 'reply_to_user_name'];

    /**
     * 评论者（登录用户）
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /**
     * 回复目标用户
     */
    public function replyToUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'reply_to_user_id');
    }

    /**
     * 父评论
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * 子评论（回复）
     */
    public function children(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * 点赞/点踩记录
     */
    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class, 'comment_id');
    }

    /**
     * 获取评论者显示名称
     */
    public function getAuthorNameAttribute(): string
    {
        if ($this->user_id && $this->user) {
            return $this->user->nickname ?? $this->user->username ?? '匿名';
        }
        return $this->nickname ?? '匿名';
    }

    /**
     * 获取评论者网址（仅匿名评论有）
     */
    public function getAuthorWebsiteAttribute(): ?string
    {
        if ($this->user_id) {
            return null;
        }
        return $this->website;
    }

    /**
     * 获取回复目标用户名称
     */
    public function getReplyToUserNameAttribute(): ?string
    {
        if ($this->reply_to_user_id && $this->replyToUser) {
            return $this->replyToUser->nickname ?? $this->replyToUser->username ?? '匿名';
        }
        return null;
    }
}
