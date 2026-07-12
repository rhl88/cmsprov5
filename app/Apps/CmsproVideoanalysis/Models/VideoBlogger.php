<?php

namespace App\Apps\CmsproVideoanalysis\Models;

use App\Models\BaseModel;

/**
 * 视频博主模型
 */
class VideoBlogger extends BaseModel
{
    protected $table = 'app_cmspro_videoanalysis_bloggers';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'platform',
        'blogger_url',
        'blogger_id',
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
        return $this->hasMany(VideoAnalysis::class, 'blogger_id', 'id');
    }
}
