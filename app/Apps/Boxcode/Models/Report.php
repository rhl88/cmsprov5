<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class Report extends BaseModel
{
    protected $table = 'app_boxcode_reports';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'software_id', 'type', 'description', 'evidence',
        'reporter_id', 'status', 'result', 'counter_notice',
    ];

    protected $casts = [
        'counter_notice' => 'array',
    ];

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id');
    }

    public function reporter()
    {
        return $this->belongsTo(\App\Models\User::class, 'reporter_id');
    }

    public function penalties()
    {
        return $this->hasMany(PenaltyAction::class, 'report_id');
    }
}
