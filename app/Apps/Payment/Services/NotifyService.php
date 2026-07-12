<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\NotifyRecord;
use App\Apps\Payment\Models\NotifyTemplate;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayProjectApiKey;
use App\Apps\Payment\Models\PayRefund;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotifyService
{
    public function __construct(
        private ApiSignatureService $signatureService,
        private EncryptionService $encryptionService,
    ) {}

    public function sendPaymentNotification(PayOrder $order): void
    {
        $record = NotifyRecord::create([
            'type' => 'payment',
            'project_id' => $order->project_id,
            'order_no' => $order->order_no,
            'url' => $order->notify_url,
            'content' => [
                'type' => 'payment',
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'amount' => $order->amount,
                'real_amount' => $order->real_amount,
                'status' => $order->status,
                'paid_at' => $order->paid_at?->toDateTimeString(),
            ],
            'status' => 0,
            'retry_count' => 0,
            'max_retry' => config('apps.payment.notify_max_retry', 5),
        ]);

        $this->sendNotification($record);
    }

    public function sendPaymentNotificationToUrl(PayOrder $order, string $targetUrl, array $extraContent = []): void
    {
        $record = NotifyRecord::create([
            'type' => 'payment',
            'project_id' => $order->project_id,
            'order_no' => $order->order_no,
            'url' => $targetUrl,
            'content' => array_merge([
                'type' => 'payment',
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'amount' => $order->amount,
                'real_amount' => $order->real_amount,
                'status' => $order->status,
                'paid_at' => $order->paid_at?->toDateTimeString(),
            ], $extraContent),
            'status' => 0,
            'retry_count' => 0,
            'max_retry' => config('apps.payment.notify_max_retry', 5),
        ]);

        $this->sendNotification($record);
    }

    public function sendRefundNotification(PayRefund $refund): void
    {
        $order = $refund->order;

        $record = NotifyRecord::create([
            'type' => 'refund',
            'project_id' => $refund->project_id,
            'order_no' => $refund->refund_no,
            'url' => $order?->notify_url,
            'content' => [
                'type' => 'refund',
                'refund_no' => $refund->refund_no,
                'out_refund_no' => $refund->out_refund_no,
                'order_no' => $order?->order_no,
                'refund_amount' => $refund->refund_amount,
                'status' => $refund->status,
                'refunded_at' => $refund->refunded_at?->toDateTimeString(),
            ],
            'status' => 0,
            'retry_count' => 0,
            'max_retry' => config('apps.payment.notify_max_retry', 5),
        ]);

        $this->sendNotification($record);
    }

    public function sendOrderClosedNotification(PayOrder $order): void
    {
        $record = NotifyRecord::create([
            'type' => 'order_closed',
            'project_id' => $order->project_id,
            'order_no' => $order->order_no,
            'url' => $order->notify_url,
            'content' => [
                'type' => 'order_closed',
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'amount' => $order->amount,
                'status' => $order->status,
                'closed_at' => now()->toDateTimeString(),
            ],
            'status' => 0,
            'retry_count' => 0,
            'max_retry' => config('apps.payment.notify_max_retry', 5),
        ]);

        $this->sendNotification($record);
    }

    private function resolveTargetUrl(NotifyRecord $record): ?string
    {
        if (!empty($record->url) && !str_contains($record->url, '/api/payment/')) {
            return $record->url;
        }

        return config('apps.payclient.server_url', url('/')) . '/api/payclient/notify';
    }

    public function sendNow(NotifyRecord $record): array
    {
        $targetUrl = $this->resolveTargetUrl($record);

        if (empty($targetUrl)) {
            $record->update([
                'status' => 2,
                'response' => '无法解析通知目标地址',
                'retry_count' => $record->retry_count + 1,
            ]);

            return [
                'success' => false,
                'message' => '无法解析通知目标地址',
                'status' => 2,
                'response' => '无法解析通知目标地址',
            ];
        }

        try {
            $content = $record->content;
            if (!isset($content['type']) && $record->type) {
                $content['type'] = $record->type;
            }
            $result = $this->dispatchByChannel($targetUrl, $content, $record->project_id);

            if ($result['success']) {
                $record->update([
                    'status' => 1,
                    'response' => $result['response'] ?? '',
                    'retry_count' => $record->retry_count + 1,
                    'next_retry_at' => null,
                ]);

                return [
                    'success' => true,
                    'message' => '发送成功',
                    'status' => 1,
                    'response' => $result['response'] ?? '',
                ];
            }

            $nextRetryAt = now()->addSeconds((int) pow(2, $record->retry_count + 1) * 60);
            $isFinalFail = $record->retry_count >= ($record->max_retry - 1);

            $record->update([
                'status' => $isFinalFail ? 2 : 0,
                'retry_count' => $record->retry_count + 1,
                'next_retry_at' => $isFinalFail ? null : $nextRetryAt,
                'response' => $result['error'] ?? $result['response'] ?? '未知错误',
            ]);

            return [
                'success' => false,
                'message' => $result['error'] ?? '发送失败',
                'status' => $isFinalFail ? 2 : 0,
                'response' => $result['error'] ?? $result['response'] ?? '',
            ];
        } catch (\Throwable $e) {
            Log::error('NotifyService: sendNow 异常', [
                'notify_id' => $record->id,
                'error' => $e->getMessage(),
            ]);

            $nextRetryAt = now()->addSeconds((int) pow(2, $record->retry_count + 1) * 60);
            $isFinalFail = $record->retry_count >= ($record->max_retry - 1);

            $record->update([
                'status' => $isFinalFail ? 2 : 0,
                'retry_count' => $record->retry_count + 1,
                'next_retry_at' => $isFinalFail ? null : $nextRetryAt,
                'response' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => '发送异常：' . $e->getMessage(),
                'status' => $isFinalFail ? 2 : 0,
                'response' => $e->getMessage(),
            ];
        }
    }

    public function retry(int $notifyId): bool
    {
        $record = NotifyRecord::find($notifyId);

        if (!$record) {
            return false;
        }

        if ($record->retry_count >= $record->max_retry) {
            return false;
        }

        $this->sendNotification($record);

        return true;
    }

    public function sendNotification(NotifyRecord $record): void
    {
        $url = $this->resolveTargetUrl($record);

        if (empty($url)) {
            $record->update([
                'status' => 2,
                'response' => '无法解析通知目标地址',
            ]);
            return;
        }

        try {
            $content = $record->content;
            if (!isset($content['type']) && $record->type) {
                $content['type'] = $record->type;
            }
            $result = $this->dispatchByChannel($url, $content, $record->project_id);

            if ($result['success']) {
                $record->update([
                    'status' => 1,
                    'response' => $result['response'] ?? '',
                ]);
            } else {
                $nextRetryAt = $record->retry_count < $record->max_retry
                    ? now()->addSeconds((int) pow(2, $record->retry_count + 1) * 60)
                    : null;

                $record->update([
                    'status' => $record->retry_count >= $record->max_retry ? 2 : 0,
                    'retry_count' => $record->retry_count + 1,
                    'next_retry_at' => $nextRetryAt,
                    'response' => $result['response'] ?? '',
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('通知发送异常', [
                'notify_id' => $record->id,
                'error' => $e->getMessage(),
            ]);

            $nextRetryAt = $record->retry_count < $record->max_retry
                ? now()->addSeconds((int) pow(2, $record->retry_count + 1) * 60)
                : null;

            $record->update([
                'status' => $record->retry_count >= $record->max_retry ? 2 : 0,
                'retry_count' => $record->retry_count + 1,
                'next_retry_at' => $nextRetryAt,
                'response' => $e->getMessage(),
            ]);
        }
    }

    private function dispatchByChannel(string $url, array $content, ?int $projectId): array
    {
        if (str_starts_with($url, 'email:')) {
            return $this->sendByEmail($url, $content);
        }

        if (str_starts_with($url, 'sms:')) {
            return $this->sendBySms($url, $content);
        }

        return $this->sendByWebhook($url, $content, $projectId);
    }

    private function sendByWebhook(string $url, array $content, ?int $projectId): array
    {
        if ($projectId) {
            $apiKey = PayProjectApiKey::where('project_id', $projectId)
                ->where('status', 1)
                ->where(function ($q) {
                    $q->whereNull('expired_at')->orWhere('expired_at', '>', now());
                })
                ->first();

            if ($apiKey) {
                $content['app_id'] = $apiKey->api_key;
                $content['timestamp'] = (string) time();
                $content['nonce'] = bin2hex(random_bytes(16));

                $secret = $this->encryptionService->decryptString($apiKey->api_secret);
                $content['sign'] = $this->signatureService->computeSignature($content, $secret);
            }
        }

        $response = Http::timeout(10)
            ->asJson()
            ->post($url, $content);

        $body = $response->body();

        if ($response->successful() && str_contains($body, 'success')) {
            return ['success' => true, 'response' => $body];
        }

        return ['success' => false, 'response' => $body];
    }

    private function sendByEmail(string $url, array $content): array
    {
        $email = substr($url, 6);

        try {
            Mail::raw(json_encode($content, JSON_UNESCAPED_UNICODE), function ($message) use ($email) {
                $message->to($email)
                    ->subject('支付通知');
            });

            return ['success' => true, 'response' => '邮件发送成功'];
        } catch (\Throwable $e) {
            return ['success' => false, 'response' => $e->getMessage()];
        }
    }

    private function sendBySms(string $url, array $content): array
    {
        $phone = substr($url, 4);

        Log::info('短信通知', [
            'phone' => $phone,
            'content' => $content,
        ]);

        return ['success' => true, 'response' => '短信已记录'];
    }

    public function listTemplates(array $filters = []): array
    {
        $query = NotifyTemplate::query();

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $paginator = $query->orderBy('id', 'desc')
            ->paginate($filters['limit'] ?? 15);

        return [
            'items' => $paginator->items(),
            'pagination' => [
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'page_size' => $paginator->perPage(),
            ],
        ];
    }

    public function createTemplate(array $data): NotifyTemplate
    {
        return NotifyTemplate::create($data);
    }

    public function updateTemplate(int $id, array $data): ?NotifyTemplate
    {
        $template = NotifyTemplate::find($id);
        if (!$template) {
            return null;
        }
        $template->update($data);
        return $template->fresh();
    }

    public function deleteTemplate(int $id): bool
    {
        $template = NotifyTemplate::find($id);
        if (!$template) {
            return false;
        }
        return $template->delete();
    }
}
