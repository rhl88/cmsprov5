<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayReconciliation extends BaseModel
{
    protected $table = 'app_payment_reconciliations';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'batch_no',
        'project_id',
        'channel_id',
        'reconcile_date',
        'total_count',
        'match_count',
        'diff_count',
        'total_amount',
        'match_amount',
        'status',
    ];

    protected $casts = [
        'reconcile_date' => 'date:Y-m-d',
        'total_count' => 'integer',
        'match_count' => 'integer',
        'diff_count' => 'integer',
        'total_amount' => 'float',
        'match_amount' => 'float',
        'status' => 'integer',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(PayReconciliationDetail::class, 'reconciliation_id');
    }

    public function diffs(): HasMany
    {
        return $this->hasMany(PayReconciliationDiff::class, 'reconciliation_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(PayChannel::class, 'channel_id');
    }
}
