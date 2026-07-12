<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayProjectApplication extends BaseModel
{
    protected $table = 'app_payment_project_applications';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_name',
        'app_description',
        'contact_name',
        'contact_email',
        'contact_phone',
        'notify_url',
        'callback_url',
        'apply_key',
        'apply_secret',
        'status',
        'project_id',
        'review_remark',
        'reviewed_at',
    ];

    protected $casts = [
        'status' => 'integer',
        'project_id' => 'integer',
        'reviewed_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $hidden = [
        'apply_secret',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }
}
