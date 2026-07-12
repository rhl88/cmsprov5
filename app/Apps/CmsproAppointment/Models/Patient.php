<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends BaseModel
{
    protected $table = 'app_cmspro_appointment_patients';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id', 'name', 'gender', 'age', 'birthday', 'phone',
        'id_card', 'address', 'medical_card_no', 'is_default', 'status',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'gender' => 'integer',
        'age' => 'integer',
        'birthday' => 'date',
        'is_default' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }
}
