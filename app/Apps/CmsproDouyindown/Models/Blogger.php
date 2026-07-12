<?php

namespace App\Apps\CmsproDouyindown\Models;

use App\Models\BaseModel;

/**
 * 抖音下载博主模型
 */
class Blogger extends BaseModel
{
    protected $table = 'app_cmspro_douyindown_bloggers';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'platform',
        'douyin_id',
        'sec_uid',
        'blogger_url',
        'nickname',
        'avatar',
        'follower_count',
        'description',
        'total_videos',
        'status',
        'last_crawled_at',
    ];

    protected $casts = [
        'follower_count' => 'integer',
        'total_videos' => 'integer',
        'status' => 'integer',
        'last_crawled_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联视频列表
     */
    public function videos()
    {
        return $this->hasMany(Video::class, 'blogger_id', 'id');
    }
}
