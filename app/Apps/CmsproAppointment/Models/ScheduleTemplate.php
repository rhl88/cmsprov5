<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleTemplate extends BaseModel
{
    protected $table = 'app_cmspro_appointment_schedule_templates';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'institution_id', 'name', 'config', 'status',
    ];

    protected $appends = ['institution_name'];

    protected $casts = [
        'institution_id' => 'integer',
        'config' => 'array',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function getInstitutionNameAttribute(): ?string
    {
        return $this->institution?->name;
    }
}
