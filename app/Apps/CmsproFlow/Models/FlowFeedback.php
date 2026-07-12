<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 工作流-执行反馈评分
 *
 * 记录用户对工作流是否好用的评价，用于反哺模板排序。
 *
 * @property int $id
 * @property int $user_id 反馈用户ID
 * @property int $flow_id 被评价的工作流ID
 * @property int $template_id 工作流来源模板ID
 * @property int $rating 评分：1-好用 -1-不好用
 * @property string|null $comment 反馈说明
 * @property string $create_time
 * @property string $update_time
 */
class FlowFeedback extends Model
{
    protected $table = 'app_cmspro_flow_feedbacks';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const RATING_GOOD = 1;
    public const RATING_BAD = -1;

    protected $fillable = [
        'user_id', 'flow_id', 'template_id', 'rating', 'comment',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'flow_id' => 'integer',
        'template_id' => 'integer',
        'rating' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
