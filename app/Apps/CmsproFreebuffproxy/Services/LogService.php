<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\CallLog;

/**
 * 调用日志服务
 *
 * 职责：记录调用日志、统计聚合、日志查询
 */
class LogService
{
    /**
     * 记录一条调用日志
     */
    public function log(array $data): CallLog
    {
        return CallLog::create([
            'account_id'        => $data['account_id'] ?? null,
            'model'             => $data['model'] ?? '',
            'stream'            => $data['stream'] ?? 1,
            'prompt_tokens'     => $data['prompt_tokens'] ?? null,
            'completion_tokens' => $data['completion_tokens'] ?? null,
            'total_tokens'      => $data['total_tokens'] ?? null,
            'duration_ms'       => $data['duration_ms'] ?? null,
            'status'            => $data['status'] ?? 'success',
            'error_message'     => $data['error_message'] ?? null,
            'client_ip'         => $data['client_ip'] ?? null,
        ]);
    }

    /**
     * 获取控制面板统计数据
     */
    public function getStatistics(): array
    {
        $today = now()->format('Y-m-d');

        $todayStats = CallLog::whereDate('create_time', $today)
            ->selectRaw('COUNT(*) as total_calls')
            ->selectRaw("SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_calls")
            ->selectRaw('COALESCE(SUM(total_tokens), 0) as total_tokens')
            ->selectRaw('COALESCE(SUM(prompt_tokens), 0) as prompt_tokens')
            ->selectRaw('COALESCE(SUM(completion_tokens), 0) as completion_tokens')
            ->first();

        $totalStats = CallLog::selectRaw('COUNT(*) as total_calls')
            ->selectRaw('COALESCE(SUM(total_tokens), 0) as total_tokens')
            ->first();

        $successRate = 0;
        if ($todayStats && $todayStats->total_calls > 0) {
            $successRate = round(($todayStats->success_calls / $todayStats->total_calls) * 100, 2);
        }

        return [
            'today_calls'         => $todayStats->total_calls ?? 0,
            'today_success_rate'  => $successRate,
            'today_total_tokens'  => $todayStats->total_tokens ?? 0,
            'today_prompt_tokens' => $todayStats->prompt_tokens ?? 0,
            'today_output_tokens' => $todayStats->completion_tokens ?? 0,
            'total_calls'         => $totalStats->total_calls ?? 0,
            'total_tokens'        => $totalStats->total_tokens ?? 0,
        ];
    }

    /**
     * 获取最近日志（用于控制面板展示）
     */
    public function getRecentLogs(int $limit = 10)
    {
        return CallLog::leftJoin('app_cmspro_freebuffproxy_accounts as a', 'app_cmspro_freebuffproxy_logs.account_id', '=', 'a.id')
            ->select('app_cmspro_freebuffproxy_logs.*')
            ->selectRaw('a.name as account_name')
            ->orderBy('app_cmspro_freebuffproxy_logs.id', 'desc')
            ->limit($limit)
            ->get();
    }
}
