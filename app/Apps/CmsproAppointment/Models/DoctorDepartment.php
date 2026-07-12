<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorDepartment extends BaseModel
{
    protected $table = 'app_cmspro_appointment_doctor_departments';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'doctor_id', 'department_id', 'is_primary', 'consultation_fee',
        'consultation_days', 'consultation_hours', 'sort', 'status',
    ];

    protected $casts = [
        'doctor_id' => 'integer',
        'department_id' => 'integer',
        'is_primary' => 'integer',
        'consultation_fee' => 'float',
        'consultation_days' => 'array',
        'consultation_hours' => 'array',
        'sort' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
}
