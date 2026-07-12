<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayProjectRefundRule extends BaseModel
{
    protected $table = 'app_payment_project_refund_rules';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'auto_refund',
        'max_refund_days',
        'partial_refund',
        'require_review',
    ];

    protected $casts = [
        'auto_refund' => 'boolean',
        'max_refund_days' => 'integer',
        'partial_refund' => 'boolean',
        'require_review' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }
}
