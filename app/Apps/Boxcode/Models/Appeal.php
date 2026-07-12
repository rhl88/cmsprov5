<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class Appeal extends BaseModel
{
    protected $table = 'app_boxcode_appeals';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'penalty_id', 'user_id', 'reason', 'status', 'review_note', 'reviewer_id',
    ];

    public function penalty()
    {
        return $this->belongsTo(PenaltyAction::class, 'penalty_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
