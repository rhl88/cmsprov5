<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentVisit extends BaseModel
{
    protected $table = 'app_cmspro_appointment_visits';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'appointment_id', 'visitor_id', 'content', 'result', 'next_visit_time',
    ];

    protected $casts = [
        'appointment_id' => 'integer',
        'visitor_id' => 'integer',
        'result' => 'integer',
        'next_visit_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }
}
