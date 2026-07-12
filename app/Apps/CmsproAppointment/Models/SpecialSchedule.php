<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialSchedule extends BaseModel
{
    protected $table = 'app_cmspro_appointment_special_schedules';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'doctor_id', 'department_id', 'schedule_date', 'time_slots', 'type', 'remark', 'status',
    ];

    protected $appends = ['doctor_name', 'department_name', 'institution_name'];

    protected $casts = [
        'doctor_id' => 'integer',
        'department_id' => 'integer',
        'schedule_date' => 'date:Y-m-d',
        'time_slots' => 'array',
        'type' => 'integer',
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

    public function getDoctorNameAttribute(): ?string
    {
        return $this->doctor?->name;
    }

    public function getDepartmentNameAttribute(): ?string
    {
        return $this->department?->name;
    }

    public function getInstitutionNameAttribute(): ?string
    {
        return $this->doctor?->institution?->name;
    }
}
