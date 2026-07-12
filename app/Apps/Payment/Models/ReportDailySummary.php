<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class ReportDailySummary extends BaseModel
{
    protected $table = 'app_payment_report_daily_summaries';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'channel_id',
        'summary_date',
        'total_orders',
        'success_orders',
        'total_amount',
        'success_amount',
        'refund_amount',
        'fee_amount',
        'net_amount',
    ];

    protected $casts = [
        'summary_date' => 'date:Y-m-d',
        'total_orders' => 'integer',
        'success_orders' => 'integer',
        'total_amount' => 'float',
        'success_amount' => 'float',
        'refund_amount' => 'float',
        'fee_amount' => 'float',
        'net_amount' => 'float',
    ];
}
