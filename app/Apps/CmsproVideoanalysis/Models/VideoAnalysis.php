<?php

namespace App\Apps\CmsproVideoanalysis\Models;

use App\Models\BaseModel;

/**
 * 视频分析模型
 */
class VideoAnalysis extends BaseModel
{
    protected $table = 'app_cmspro_videoanalysis_videos';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 分析状态常量
    public const STATUS_PENDING = 0;
    public const STATUS_ANALYZING = 1;
    public const STATUS_COMPLETED = 2;
    public const STATUS_FAILED = 3;

    protected $fillable = [
        'blogger_id',
        'video_url',
        'video_id',
        'title',
        'cover_url',
        'duration',
        'published_at',
        'view_count',
        'like_count',
        'comment_count',
        'share_count',
        'transcript',
        'ai_summary',
        'ai_blogger_profile',
        'ai_concepts',
        'ai_sentiment',
        'ai_sentiment_detail',
        'analysis_status',
        'analysis_error',
    ];

    protected $casts = [
        'blogger_id' => 'integer',
        'duration' => 'integer',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'comment_count' => 'integer',
        'share_count' => 'integer',
        'analysis_status' => 'integer',
        'published_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联博主
     */
    public function blogger()
    {
        return $this->belongsTo(VideoBlogger::class, 'blogger_id', 'id');
    }
}
