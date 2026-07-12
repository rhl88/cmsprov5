<?php

namespace App\Apps\Boxcode\Models;

use App\Models\User;
use App\Models\BaseModel;

class PenaltyAction extends BaseModel
{
    protected $table = 'app_boxcode_penalty_actions';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'level', 'reason', 'action', 'report_id', 'expires_at',
    ];

    protected $casts = [
        'level' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function report()
    {
        return $this->belongsTo(Report::class, 'report_id');
    }

    public function appeals()
    {
        return $this->hasMany(Appeal::class, 'penalty_id');
    }
}
