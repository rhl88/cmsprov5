<?php

namespace App\Apps\CmsproAppointment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends BaseModel
{
    protected $table = 'app_cmspro_appointment_appointments';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 预约状态常量
    public const STATUS_PENDING = 0;       // 待确认
    public const STATUS_CONFIRMED = 1;     // 已确认
    public const STATUS_ARRIVED = 2;       // 已到诊
    public const STATUS_CONSULTING = 3;    // 就诊中
    public const STATUS_COMPLETED = 4;     // 已完成
    public const STATUS_EXPIRED = 5;       // 已过期
    public const STATUS_NO_SHOW = 6;       // 爽约
    public const STATUS_CANCELLED = 7;     // 已取消

    // 支付状态常量
    public const PAY_STATUS_NONE = 0;      // 无需支付
    public const PAY_STATUS_PENDING = 1;   // 待支付
    public const PAY_STATUS_PAID = 2;      // 已支付
    public const PAY_STATUS_REFUNDED = 3;  // 已退款

    // 有效预约状态（用于号源统计）
    public const VALID_STATUSES = [0, 1, 2, 3, 4];

    protected $fillable = [
        'order_no', 'patient_id', 'user_id', 'institution_id', 'doctor_id', 'department_id',
        'appointment_date', 'time_slot_start', 'time_slot_end',
        'consultation_fee', 'fee_source', 'channel', 'source',
        'consult_content', 'remark', 'status', 'pay_status',
        'pay_order_no', 'paid_at', 'confirmed_at', 'cancelled_at', 'cancel_reason',
    ];

    protected $appends = ['patient_name', 'doctor_name', 'department_name', 'institution_name', 'time_slot'];

    protected $casts = [
        'patient_id' => 'integer',
        'user_id' => 'integer',
        'institution_id' => 'integer',
        'doctor_id' => 'integer',
        'department_id' => 'integer',
        'appointment_date' => 'date',
        'consultation_fee' => 'float',
        'source' => 'integer',
        'status' => 'integer',
        'pay_status' => 'integer',
        'paid_at' => 'datetime:Y-m-d H:i:s',
        'confirmed_at' => 'datetime:Y-m-d H:i:s',
        'cancelled_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AppointmentLog::class, 'appointment_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(AppointmentVisit::class, 'appointment_id');
    }

    public function getPatientNameAttribute(): ?string
    {
        return $this->patient?->name;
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
        return $this->institution?->name;
    }

    public function getTimeSlotAttribute(): string
    {
        return $this->time_slot_start && $this->time_slot_end
            ? $this->time_slot_start . '-' . $this->time_slot_end
            : '';
    }
}
