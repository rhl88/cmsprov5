<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentLog extends BaseModel
{
    protected $table = 'app_cmspro_appointment_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'appointment_id', 'action', 'old_status', 'new_status',
        'operator_id', 'operator_type', 'remark',
    ];

    protected $casts = [
        'appointment_id' => 'integer',
        'old_status' => 'integer',
        'new_status' => 'integer',
        'operator_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }
}
