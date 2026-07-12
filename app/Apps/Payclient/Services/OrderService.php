<?php

namespace App\Apps\Payclient\Services;

use App\Apps\Payclient\Models\PayClientOrder;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function __construct(
        private PaymentClientService $clientService,
        private ConfigService $configService,
    ) {}

    public function createOrder(array $data): array
    {
        Log::info('Payclient OrderService: createOrder 开始', [
            'out_trade_no' => $data['out_trade_no'] ?? '',
            'amount' => $data['amount'] ?? 0,
            'pay_method' => $data['pay_method'] ?? '',
            'user_id' => $data['user_id'] ?? null,
            'subject' => $data['subject'] ?? '',
            'notify_url' => $data['notify_url'] ?? null,
            'callback_url' => $data['callback_url'] ?? null,
        ]);

        if (empty($data['out_trade_no'])) {
            $data['out_trade_no'] = $this->generateOutTradeNo();
            Log::info('Payclient OrderService: 生成新的 out_trade_no', ['out_trade_no' => $data['out_trade_no']]);
        }

        Log::info('Payclient OrderService: 调用服务端创建订单 API');

        $result = $this->clientService->createOrder($data);

        Log::info('Payclient OrderService: 服务端API返回', [
            'success' => $result['success'] ?? false,
            'message' => $result['message'] ?? '',
            'has_order_no' => !empty($result['data']['order_no']),
            'has_pay_url' => !empty($result['data']['pay_url']),
            'has_qr_code' => !empty($result['data']['qr_code']),
            'order_no' => $result['data']['order_no'] ?? '',
        ]);

        $order = PayClientOrder::create([
            'out_trade_no' => $data['out_trade_no'],
            'order_no' => $result['data']['order_no'] ?? '',
            'amount' => $data['amount'],
            'real_amount' => null,
            'pay_method' => $data['pay_method'] ?? '',
            'subject' => $data['subject'] ?? '',
            'body' => $data['body'] ?? '',
            'status' => PayClientOrder::STATUS_PENDING,
            'pay_url' => $result['data']['pay_url'] ?? '',
            'user_id' => $data['user_id'] ?? null,
            'currency_type_id' => $data['currency_type_id'] ?? null,
        ]);

        Log::info('Payclient OrderService: 本地订单已创建', [
            'local_order_id' => $order->id,
            'local_out_trade_no' => $order->out_trade_no,
            'local_order_no' => $order->order_no,
            'local_status' => $order->status,
            'local_status_text' => '待支付',
        ]);

        return [
            'success' => $result['success'],
            'data' => array_merge($result['data'], ['local_order' => $order]),
            'message' => $result['message'],
        ];
    }

    public function queryOrder(string $outTradeNo): array
    {
        $result = $this->clientService->queryOrder($outTradeNo);

        if ($result['success']) {
            $localOrder = PayClientOrder::where('out_trade_no', $outTradeNo)->first();
            if ($localOrder) {
                $this->updateLocalOrder($localOrder, $result['data']);
            }
        }

        return $result;
    }

    public function closeOrder(string $outTradeNo): array
    {
        $result = $this->clientService->closeOrder($outTradeNo);

        if ($result['success']) {
            $localOrder = PayClientOrder::where('out_trade_no', $outTradeNo)->first();
            if ($localOrder) {
                $localOrder->update(['status' => PayClientOrder::STATUS_CLOSED]);
            }
        }

        return $result;
    }

    public function listOrders(array $filters = []): array
    {
        $query = PayClientOrder::query();

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('out_trade_no', 'like', "%{$keyword}%")
                    ->orWhere('subject', 'like', "%{$keyword}%")
                    ->orWhere('order_no', 'like', "%{$keyword}%");
            });
        }

        $query->orderBy('id', 'desc');

        $perPage = $filters['per_page'] ?? 15;

        return $query->paginate($perPage)->toArray();
    }

    public function syncOrderStatus(string $outTradeNo): array
    {
        $result = $this->clientService->queryOrder($outTradeNo);

        if ($result['success']) {
            $localOrder = PayClientOrder::where('out_trade_no', $outTradeNo)->first();
            if ($localOrder) {
                $this->updateLocalOrder($localOrder, $result['data']);
            }
        }

        return $result;
    }

    public function updateLocalOrder(PayClientOrder $order, array $serverData): void
    {
        $oldStatus = $order->status;
        $updateData = [];

        $fieldMap = [
            'order_no' => 'order_no',
            'amount' => 'amount',
            'real_amount' => 'real_amount',
            'pay_method' => 'pay_method',
            'subject' => 'subject',
            'body' => 'body',
            'pay_url' => 'pay_url',
        ];

        foreach ($fieldMap as $serverKey => $localKey) {
            if (array_key_exists($serverKey, $serverData) && $serverData[$serverKey] !== null) {
                $updateData[$localKey] = $serverData[$serverKey];
            }
        }

        if (isset($serverData['status'])) {
            $updateData['status'] = (int) $serverData['status'];
        }

        if (isset($serverData['paid_at'])) {
            $updateData['paid_at'] = $serverData['paid_at'];
        }

        if (!empty($updateData)) {
            $order->update($updateData);
        }

        if ($oldStatus === PayClientOrder::STATUS_PENDING
            && $order->fresh()->status === PayClientOrder::STATUS_PAID) {
            $this->rechargeToFinance($order->fresh());
        }
    }

    private function rechargeToFinance(PayClientOrder $order): void
    {
        if (empty($order->currency_type_id) || empty($order->user_id)) {
            Log::info('Payclient OrderService: 跳过充值到资金账户（缺少 user_id 或 currency_type_id）', [
                'out_trade_no' => $order->out_trade_no,
            ]);
            return;
        }

        try {
            if (!$this->configService->checkDependencies()) {
                $missing = implode('、', $this->configService->getMissingDependencies());
                Log::error('Payclient OrderService: 充值到资金账户失败，依赖应用未启用', [
                    'out_trade_no' => $order->out_trade_no,
                    'missing' => $missing,
                ]);
                return;
            }

            $lockKey = 'payclient:recharge_lock:' . $order->out_trade_no;
            if (!\Illuminate\Support\Facades\Cache::add($lockKey, 1, 60)) {
                Log::warning('Payclient OrderService: 充值到资金账户跳过（并发锁已存在）', [
                    'out_trade_no' => $order->out_trade_no,
                ]);
                return;
            }

            $accountService = app(\App\Apps\Finance\Services\AccountService::class);
            $accountService->recharge(
                $order->user_id,
                $order->currency_type_id,
                (float) ($order->settlement_amount ?? $order->real_amount ?? $order->amount),
                'payclient.recharge',
                $order->out_trade_no,
                '聚合支付充值，订单号：' . $order->out_trade_no
            );

            Log::info('Payclient OrderService: 充值到资金账户成功', [
                'out_trade_no' => $order->out_trade_no,
                'user_id' => $order->user_id,
                'settlement_amount' => $order->settlement_amount ?? $order->real_amount ?? $order->amount,
            ]);
        } catch (\Throwable $e) {
            Log::error('Payclient OrderService: 充值到资金账户异常', [
                'out_trade_no' => $order->out_trade_no,
                'user_id' => $order->user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function generateOutTradeNo(): string
    {
        return 'PC' . date('YmdHis') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }
}
