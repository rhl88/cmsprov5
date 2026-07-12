<?php

namespace App\Apps\CmsproDiandian\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareRecord extends BaseModel
{
    protected $table = 'app_cmspro_diandian_share_records';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'share_id',
        'sharer_id',
        'invitee_id',
        'share_time',
        'invite_time',
        'status',
    ];

    protected $casts = [
        'share_time' => 'datetime:Y-m-d H:i:s',
        'invite_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联分享者
     */
    public function sharer(): BelongsTo
    {
        return $this->belongsTo(GameUser::class, 'sharer_id');
    }

    /**
     * 关联被邀请者
     */
    public function invitee(): BelongsTo
    {
        return $this->belongsTo(GameUser::class, 'invitee_id');
    }
}
