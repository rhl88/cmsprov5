<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Badge extends BaseModel
{
    protected $table = 'app_cmspro_forum_badges';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['name', 'description', 'icon', 'type', 'condition'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 用户勋章
    public function userBadges()
    {
        return $this->hasMany(UserBadge::class, 'badge_id');
    }
}
