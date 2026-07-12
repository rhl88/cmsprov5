<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Report extends BaseModel
{
    protected $table = 'app_cmspro_forum_reports';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['user_id', 'reportable_id', 'reportable_type', 'reason', 'description', 'status', 'handler_id', 'handle_result'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 多态关联：举报目标
    public function reportable()
    {
        return $this->morphTo();
    }

    /**
     * 多态关联类型映射引导
     */
    protected static function booted(): void
    {
        parent::booted();

        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'topic' => \App\Apps\CmsproForum\Models\Topic::class,
            'reply' => \App\Apps\CmsproForum\Models\Reply::class,
        ]);
    }

    // 举报用户
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    // 处理人
    public function handler()
    {
        return $this->belongsTo(\App\Models\AdminUser::class, 'handler_id');
    }
}
