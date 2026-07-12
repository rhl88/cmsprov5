<?php

namespace App\Apps\CmsproDouyindown\Models;

use App\Models\BaseModel;

/**
 * 抖音下载视频模型
 */
class Video extends BaseModel
{
    protected $table = 'app_cmspro_douyindown_videos';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 解析状态常量
    public const STATUS_PENDING = 0;   // 待解析
    public const STATUS_RESOLVING = 1; // 解析中
    public const STATUS_SUCCESS = 2;   // 解析成功
    public const STATUS_FAILED = 3;    // 解析失败

    protected $fillable = [
        'blogger_id',
        'video_id',
        'video_url',
        'title',
        'cover_url',
        'duration',
        'published_at',
        'view_count',
        'like_count',
        'comment_count',
        'share_count',
        'direct_url',
        'direct_url_expires_at',
        'resolve_status',
        'resolve_error',
        'resolved_at',
        'download_status',
        'download_path',
        'downloaded_at',
    ];

    protected $casts = [
        'blogger_id' => 'integer',
        'duration' => 'integer',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'comment_count' => 'integer',
        'share_count' => 'integer',
        'resolve_status' => 'integer',
        'download_status' => 'integer',
        'published_at' => 'datetime:Y-m-d H:i:s',
        'direct_url_expires_at' => 'datetime:Y-m-d H:i:s',
        'resolved_at' => 'datetime:Y-m-d H:i:s',
        'downloaded_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联博主
     */
    public function blogger()
    {
        return $this->belongsTo(Blogger::class, 'blogger_id', 'id');
    }

    /**
     * 直链是否已过期
     */
    public function isDirectUrlExpired(): bool
    {
        if (empty($this->direct_url) || empty($this->direct_url_expires_at)) {
            return true;
        }

        return strtotime($this->direct_url_expires_at) < time();
    }
}
