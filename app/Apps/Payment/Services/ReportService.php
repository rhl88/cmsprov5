<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayRefund;
use App\Apps\Payment\Models\ReportDailySummary;

class ReportService
{
    public function dailySummary(string $startDate, string $endDate, ?int $projectId = null): array
    {
        $query = ReportDailySummary::whereBetween('summary_date', [$startDate, $endDate]);

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $details = $query->orderBy('summary_date', 'desc')->get();

        $summary = [
            'total_orders' => $details->sum('total_orders'),
            'success_orders' => $details->sum('success_orders'),
            'total_amount' => $details->sum('total_amount'),
            'success_amount' => $details->sum('success_amount'),
            'refund_amount' => $details->sum('refund_amount'),
            'fee_amount' => $details->sum('fee_amount'),
            'net_amount' => $details->sum('net_amount'),
        ];

        return [
            'summary' => $summary,
            'details' => $details,
        ];
    }

    public function channelAnalysis(string $startDate, string $endDate, ?int $projectId = null): array
    {
        $query = ReportDailySummary::whereBetween('summary_date', [$startDate, $endDate]);

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $data = $query->get();

        $grouped = $data->groupBy('channel_id')->map(function ($items) {
            return [
                'channel_id' => $items->first()->channel_id,
                'total_orders' => $items->sum('total_orders'),
                'success_orders' => $items->sum('success_orders'),
                'total_amount' => $items->sum('total_amount'),
                'success_amount' => $items->sum('success_amount'),
                'refund_amount' => $items->sum('refund_amount'),
                'fee_amount' => $items->sum('fee_amount'),
                'net_amount' => $items->sum('net_amount'),
            ];
        })->values();

        return $grouped->toArray();
    }

    public function export(string $startDate, string $endDate, ?int $projectId = null): string
    {
        $query = ReportDailySummary::whereBetween('summary_date', [$startDate, $endDate]);

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $data = $query->orderBy('summary_date', 'desc')->get();

        $headers = [
            '日期', '项目ID', '渠道ID', '总订单数', '成功订单数',
            '总金额', '成功金额', '退款金额', '手续费', '净金额',
        ];

        $lines = [implode(',', $headers)];

        foreach ($data as $row) {
            $lines[] = implode(',', [
                $row->summary_date,
                $row->project_id,
                $row->channel_id,
                $row->total_orders,
                $row->success_orders,
                $row->total_amount,
                $row->success_amount,
                $row->refund_amount,
                $row->fee_amount,
                $row->net_amount,
            ]);
        }

        return implode("\n", $lines);
    }

    public function generateDailyReport(string $date): void
    {
        $orders = PayOrder::whereDate('create_time', $date)->get();

        $grouped = $orders->groupBy(function ($order) {
            return $order->project_id . '_' . $order->channel_id;
        });

        foreach ($grouped as $key => $groupOrders) {
            $first = $groupOrders->first();

            $totalOrders = $groupOrders->count();
            $successOrders = $groupOrders->where('status', 1)->count()
                + $groupOrders->where('status', 3)->count()
                + $groupOrders->where('status', 4)->count();
            $totalAmount = $groupOrders->sum('amount');
            $successAmount = $groupOrders->whereIn('status', [1, 3, 4])->sum('amount');

            $refundAmount = PayRefund::where('project_id', $first->project_id)
                ->where('channel_id', $first->channel_id)
                ->where('status', 1)
                ->whereDate('create_time', $date)
                ->sum('refund_amount');

            $feeAmount = $groupOrders->whereIn('status', [1, 3, 4])->sum('fee_amount');
            $netAmount = $successAmount - $refundAmount - $feeAmount;

            ReportDailySummary::updateOrCreate(
                [
                    'project_id' => $first->project_id,
                    'channel_id' => $first->channel_id,
                    'summary_date' => $date,
                ],
                [
                    'total_orders' => $totalOrders,
                    'success_orders' => $successOrders,
                    'total_amount' => $totalAmount,
                    'success_amount' => $successAmount,
                    'refund_amount' => $refundAmount,
                    'fee_amount' => $feeAmount,
                    'net_amount' => $netAmount,
                ]
            );
        }
    }
}
