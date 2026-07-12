<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hold extends BaseModel
{
    protected $table = 'app_cmspro_appointment_holds';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 预占状态常量
    public const STATUS_RELEASED = 0;  // 已释放
    public const STATUS_HOLDING = 1;   // 预占中
    public const STATUS_USED = 2;      // 已使用

    protected $fillable = [
        'doctor_id', 'department_id', 'appointment_date',
        'time_slot_start', 'time_slot_end', 'hold_token',
        'user_id', 'expire_time', 'status',
    ];

    protected $casts = [
        'doctor_id' => 'integer',
        'department_id' => 'integer',
        'appointment_date' => 'date',
        'user_id' => 'integer',
        'expire_time' => 'datetime:Y-m-d H:i:s',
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
