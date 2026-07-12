<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class Notification extends BaseModel
{
    protected $table = 'app_boxcode_notifications';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'type', 'title', 'content', 'user_id',
        'is_read', 'pinned', 'dismissed_by_ids',
    ];

    protected $casts = [
        'is_read' => 'integer',
        'pinned' => 'integer',
        'dismissed_by_ids' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
