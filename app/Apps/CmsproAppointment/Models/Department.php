<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends BaseModel
{
    protected $table = 'app_cmspro_appointment_departments';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'institution_id', 'name', 'parent_id', 'icon', 'introduction',
        'consultation_fee_enabled', 'consultation_fee_default', 'consultation_fee_config',
        'sort', 'status',
    ];

    protected $appends = ['institution_name'];

    protected $casts = [
        'institution_id' => 'integer',
        'parent_id' => 'integer',
        'consultation_fee_enabled' => 'integer',
        'consultation_fee_default' => 'float',
        'consultation_fee_config' => 'array',
        'sort' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function doctorDepartments(): HasMany
    {
        return $this->hasMany(DoctorDepartment::class, 'department_id');
    }

    public function getInstitutionNameAttribute(): ?string
    {
        return $this->institution?->name;
    }
}
