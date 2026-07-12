<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends BaseModel
{
    protected $table = 'app_cmspro_appointment_doctors';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'institution_id', 'name', 'code', 'avatar', 'gender', 'title',
        'is_expert', 'specialty', 'introduction',
        'is_suspended', 'suspend_reason', 'suspend_start_date', 'suspend_end_date',
        'is_featured', 'sort', 'status',
    ];

    protected $casts = [
        'institution_id' => 'integer',
        'gender' => 'integer',
        'is_expert' => 'integer',
        'is_suspended' => 'integer',
        'is_featured' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'suspend_start_date' => 'date',
        'suspend_end_date' => 'date',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function doctorDepartments(): HasMany
    {
        return $this->hasMany(DoctorDepartment::class, 'doctor_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'doctor_id');
    }

    public function specialSchedules(): HasMany
    {
        return $this->hasMany(SpecialSchedule::class, 'doctor_id');
    }
}
