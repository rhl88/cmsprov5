<?php

namespace App\Apps\CmsproOpencode\Services;

use App\Apps\CmsproOpencode\Models\OpencodeLog;
use Illuminate\Support\Facades\Log;

class LogService
{
    public function isEnabled(): bool
    {
        return config('apps.cmspro.opencode.log_enabled', false);
    }

    public function recordSuccess(string $model, int $tokensInput, int $tokensOutput, int $elapsedMs, string $ip = ''): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        try {
            OpencodeLog::create([
                'model' => $model,
                'tokens_input' => $tokensInput,
                'tokens_output' => $tokensOutput,
                'elapsed_ms' => $elapsedMs,
                'status' => 'success',
                'ip' => $ip,
            ]);
        } catch (\Throwable $e) {
            Log::error('[Opencode] 记录日志失败', ['error' => $e->getMessage()]);
        }
    }

    public function recordError(string $model, string $errorMessage, int $elapsedMs, string $ip = ''): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        try {
            OpencodeLog::create([
                'model' => $model,
                'elapsed_ms' => $elapsedMs,
                'status' => 'error',
                'error_message' => $errorMessage,
                'ip' => $ip,
            ]);
        } catch (\Throwable $e) {
            Log::error('[Opencode] 记录日志失败', ['error' => $e->getMessage()]);
        }
    }

    public function getLogs(int $page = 1, int $perPage = 50, string $status = ''): array
    {
        $query = OpencodeLog::orderBy('id', 'desc');

        if ($status && in_array($status, ['success', 'error'])) {
            $query->where('status', $status);
        }

        $total = $query->count();
        $items = $query->skip(($page - 1) * $perPage)->take($perPage)->get();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    public function clearLogs(): void
    {
        try {
            OpencodeLog::truncate();
        } catch (\Throwable $e) {
            Log::error('[Opencode] 清空日志失败', ['error' => $e->getMessage()]);
        }
    }

    public function getStats(): array
    {
        try {
            // 单次 SQL 聚合查询，替代原来的 5 次独立查询
            $stats = OpencodeLog::selectRaw('
                COUNT(*) AS total_calls,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS success_calls,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS error_calls,
                COALESCE(SUM(tokens_input), 0) AS total_tokens_input,
                COALESCE(SUM(tokens_output), 0) AS total_tokens_output
            ', ['success', 'error'])->first();

            return [
                'total_calls' => (int) ($stats->total_calls ?? 0),
                'success_calls' => (int) ($stats->success_calls ?? 0),
                'error_calls' => (int) ($stats->error_calls ?? 0),
                'total_tokens_input' => (int) ($stats->total_tokens_input ?? 0),
                'total_tokens_output' => (int) ($stats->total_tokens_output ?? 0),
            ];
        } catch (\Throwable $e) {
            return [
                'total_calls' => 0,
                'success_calls' => 0,
                'error_calls' => 0,
                'total_tokens_input' => 0,
                'total_tokens_output' => 0,
            ];
        }
    }
}
