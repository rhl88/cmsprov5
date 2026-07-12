<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Models\PayWithdrawal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyPayclientOnWithdrawal
{
    public function handle(PayWithdrawal $withdrawal): void
    {
        Log::info('Payment Listener NotifyPayclientOnWithdrawal: 开始通知提现结果', [
            'withdrawal_no' => $withdrawal->withdrawal_no,
            'status' => $withdrawal->status,
        ]);

        try {
            $project = $withdrawal->project;

            if (!$project) {
                Log::warning('Payment Listener NotifyPayclientOnWithdrawal: 提现记录无关联项目');
                return;
            }

            $payclientNotifyUrl = config('apps.payclient.server_url', url('/')) . '/api/payclient/notify';

            $notifyData = [
                'type' => 'withdrawal',
                'withdrawal_no' => $withdrawal->withdrawal_no,
                'amount' => (string) $withdrawal->amount,
                'fee_amount' => (string) $withdrawal->fee_amount,
                'real_amount' => (string) $withdrawal->real_amount,
                'status' => $withdrawal->status,
                'review_remark' => $withdrawal->review_remark ?? '',
                'transferred_at' => $withdrawal->transferred_at ? $withdrawal->transferred_at->format('Y-m-d H:i:s') : '',
            ];

            $credentials = $this->getPayclientCredentials();

            if (empty($credentials['app_id']) || empty($credentials['app_secret'])) {
                Log::error('Payment Listener NotifyPayclientOnWithdrawal: 无法获取 Payclient 凭证');
                return;
            }

            $notifyData['app_id'] = $credentials['app_id'];
            $notifyData['nonce'] = bin2hex(random_bytes(16));
            $notifyData['timestamp'] = (string) time();
            $notifyData['sign'] = $this->generateSign($notifyData, $credentials['app_secret']);

            $response = Http::timeout(10)->post($payclientNotifyUrl, $notifyData);

            Log::info('Payment Listener NotifyPayclientOnWithdrawal: Payclient 响应', [
                'withdrawal_no' => $withdrawal->withdrawal_no,
                'http_status' => $response->status(),
                'body' => substr($response->body(), 0, 500),
            ]);
        } catch (\Throwable $e) {
            Log::error('Payment Listener NotifyPayclientOnWithdrawal: 通知失败', [
                'withdrawal_no' => $withdrawal->withdrawal_no,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function getPayclientCredentials(): array
    {
        try {
            $configModel = \DB::table('app_payclient_config')
                ->where('config_key', 'app_secret')
                ->first();

            if (!$configModel) {
                return ['app_id' => '', 'app_secret' => ''];
            }

            $appIdRow = \DB::table('app_payclient_config')
                ->where('config_key', 'app_id')
                ->first();

            $appId = $appIdRow ? $appIdRow->config_value : '';
            $decryptedSecret = \Crypt::decryptString($configModel->config_value);

            return [
                'app_id' => $appId,
                'app_secret' => $decryptedSecret,
            ];
        } catch (\Throwable $e) {
            Log::error('Payment Listener NotifyPayclientOnWithdrawal: 获取凭证失败', [
                'error' => $e->getMessage(),
            ]);
            return ['app_id' => '', 'app_secret' => ''];
        }
    }

    private function generateSign(array $data, string $secret): string
    {
        unset($data['sign']);
        ksort($data);
        $signString = http_build_query($data) . '&key=' . $secret;
        return hash_hmac('sha256', $signString, $secret);
    }
}
