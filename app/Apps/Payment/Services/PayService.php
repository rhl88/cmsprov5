<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Gateways\GatewayFactory;
use App\Apps\Payment\Models\PayChannelConfig;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayOrderLog;
use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Models\PayProjectChannel;
use Illuminate\Support\Facades\Log;

class PayService
{
    public function createOrder(array $data, PayProject $project): array
    {
        Log::info('PayService: createOrder 开始', [
            'out_trade_no' => $data['out_trade_no'] ?? '',
            'amount' => $data['amount'] ?? 0,
            'pay_method' => $data['pay_method'] ?? '',
            'project_id' => $project->id,
            'project_name' => $project->name,
        ]);

        $existingOrder = PayOrder::where('out_trade_no', $data['out_trade_no'])
            ->where('project_id', $project->id)
            ->first();

        if ($existingOrder) {
            Log::info('PayService: 订单已存在', ['order_no' => $existingOrder->order_no]);
            return [
                'success' => true,
                'order_no' => $existingOrder->order_no,
                'pay_url' => $existingOrder->pay_url,
                'qr_code' => $existingOrder->pay_url,
                'message' => '订单已存在',
            ];
        }

        if (!empty($project->ip_whitelist) && is_array($project->ip_whitelist)) {
            $clientIp = $data['client_ip'] ?? request()->ip();
            if (!in_array($clientIp, $project->ip_whitelist)) {
                Log::warning('PayService: IP不在白名单', ['client_ip' => $clientIp, 'whitelist' => $project->ip_whitelist]);
                return ['success' => false, 'message' => 'IP不在白名单中'];
            }
        }

        Log::info('PayService: 开始匹配路由规则', [
            'pay_method' => $data['pay_method'] ?? '',
            'amount' => $data['amount'] ?? 0,
        ]);

        $rule = app(RoutingService::class)->matchRule(
            $project->id,
            $data['pay_method'],
            $data['amount']
        );

        if (!$rule) {
            Log::error('PayService: 未匹配到可用路由规则', [
                'project_id' => $project->id,
                'pay_method' => $data['pay_method'] ?? '',
                'amount' => $data['amount'] ?? 0,
            ]);
            return ['success' => false, 'message' => '未匹配到可用路由规则'];
        }

        Log::info('PayService: 路由匹配成功', [
            'rule_id' => $rule->id,
            'rule_name' => $rule->name,
            'channel_id' => $rule->channel_id,
            'pay_method' => $rule->pay_method,
        ]);

        $channelId = $rule->channel_id;

        if (config('apps.payment.enable_risk_check', true)) {
            $riskResult = app(RiskEngine::class)->evaluateRisk($project->id, $data);

            if (!$riskResult['passed']) {
                Log::warning('PayService: 风控检查未通过', $riskResult);
                return [
                    'success' => false,
                    'message' => '风控检查未通过',
                    'action' => $riskResult['action'],
                    'matched_rules' => $riskResult['matched_rules'],
                ];
            }
        }

        $channelConfig = PayChannelConfig::where('channel_id', $channelId)
            ->first();

        if (!$channelConfig) {
            Log::error('PayService: 渠道配置不存在', [
                'channel_id' => $channelId,
            ]);
            return ['success' => false, 'message' => '渠道配置不存在'];
        }

        Log::info('PayService: 渠道配置已找到', [
            'channel_config_id' => $channelConfig->id,
            'channel_id' => $channelConfig->channel_id,
        ]);

        $decryptedConfig = app(EncryptionService::class)->decrypt($channelConfig->config);
        $channel = $rule->channel;

        if (!$channel) {
            Log::error('PayService: 渠道不存在', ['channel_id' => $channelId]);
            return ['success' => false, 'message' => '渠道不存在'];
        }

        Log::info('PayService: 准备调用网关', [
            'channel_code' => $channel->code,
            'channel_name' => $channel->name,
            'gateway_params' => [
                'out_trade_no' => $data['out_trade_no'],
                'amount' => $data['amount'],
                'pay_method' => $data['pay_method'],
                'notify_url' => $data['notify_url'] ?? $project->notify_url,
                'callback_url' => $data['callback_url'] ?? $project->callback_url,
            ],
        ]);

        $gateway = GatewayFactory::make($channel->code);

        $gatewayResult = $gateway->createOrder([
            'out_trade_no' => $data['out_trade_no'],
            'amount' => $data['amount'],
            'subject' => $data['subject'] ?? '',
            'body' => $data['body'] ?? '',
            'pay_method' => $data['pay_method'],
            'notify_url' => $data['notify_url'] ?? $project->notify_url,
            'callback_url' => $data['callback_url'] ?? $project->callback_url,
            'client_ip' => $data['client_ip'] ?? '',
        ], $decryptedConfig);

        Log::info('PayService: 网关返回结果', [
            'gateway_success' => $gatewayResult['success'] ?? false,
            'gateway_error' => $gatewayResult['error'] ?? '',
            'has_pay_url' => !empty($gatewayResult['pay_url']),
            'has_qr_code' => !empty($gatewayResult['qr_code']),
            'channel_order_no' => $gatewayResult['channel_order_no'] ?? '',
        ]);

        if (empty($gatewayResult['success'])) {
            Log::error('PayService: 网关下单失败', [
                'error' => $gatewayResult['error'] ?? '未知错误',
                'channel_code' => $channel->code,
                'out_trade_no' => $data['out_trade_no'],
            ]);
            return [
                'success' => false,
                'message' => $gatewayResult['error'] ?? '渠道网关下单失败',
                'pay_url' => null,
                'qr_code' => null,
            ];
        }

        $orderNo = config('apps.payment.order_prefix', 'PAY')
            . date('YmdHis')
            . mt_rand(1000, 9999);

        $order = PayOrder::create([
            'order_no' => $orderNo,
            'out_trade_no' => $data['out_trade_no'],
            'project_id' => $project->id,
            'channel_id' => $channelId,
            'project_channel_id' => $rule->project_id > 0 ? $this->getProjectChannelId($project->id, $channelId) : null,
            'channel_order_no' => $gatewayResult['channel_order_no'] ?? null,
            'pay_method' => $data['pay_method'],
            'subject' => $data['subject'] ?? '',
            'body' => $data['body'] ?? null,
            'amount' => $data['amount'],
            'client_ip' => $data['client_ip'] ?? null,
            'notify_url' => $data['notify_url'] ?? $project->notify_url,
            'callback_url' => $data['callback_url'] ?? $project->callback_url,
            'pay_url' => $gatewayResult['pay_url'] ?? null,
            'expired_at' => now()->addMinutes(config('apps.payment.order_timeout', 30)),
            'status' => 0,
        ]);

        Log::info('PayService: 服务端订单创建成功', [
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'out_trade_no' => $order->out_trade_no,
            'channel_order_no' => $order->channel_order_no,
            'amount' => $order->amount,
            'pay_method' => $order->pay_method,
            'status' => 0,
            'status_text' => '待支付',
            'expired_at' => $order->expired_at ? $order->expired_at->format('Y-m-d H:i:s') : null,
        ]);

        PayOrderLog::create([
            'order_id' => $order->id,
            'from_status' => 0,
            'to_status' => 0,
            'action' => 'create',
            'operator_id' => $data['operator_id'] ?? null,
            'remark' => '创建支付订单',
        ]);

        Log::info('PayService: createOrder 完成 - 返回给客户端', [
            'success' => true,
            'order_no' => $order->order_no,
            'has_pay_url' => !empty($gatewayResult['pay_url']),
            'has_qr_code' => !empty($gatewayResult['qr_code']),
        ]);

        return [
            'success' => true,
            'order_no' => $order->order_no,
            'pay_url' => $gatewayResult['pay_url'] ?? null,
            'qr_code' => $gatewayResult['qr_code'] ?? $gatewayResult['pay_url'] ?? null,
        ];
    }

    public function queryOrder(string $outTradeNo, PayProject $project): array
    {
        $order = PayOrder::where('out_trade_no', $outTradeNo)
            ->where('project_id', $project->id)
            ->first();

        if (!$order) {
            return ['success' => false, 'message' => '订单不存在'];
        }

        return [
            'success' => true,
            'order' => [
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'amount' => $order->amount,
                'real_amount' => $order->real_amount,
                'fee_amount' => $order->fee_amount,
                'settlement_amount' => $order->settlement_amount,
                'pay_method' => $order->pay_method,
                'status' => $order->status,
                'paid_at' => $order->paid_at?->toDateTimeString(),
                'create_time' => $order->create_time?->toDateTimeString(),
            ],
        ];
    }

    public function closeOrder(string $outTradeNo, PayProject $project): array
    {
        $order = PayOrder::where('out_trade_no', $outTradeNo)
            ->where('project_id', $project->id)
            ->where('status', 0)
            ->first();

        if (!$order) {
            return ['success' => false, 'message' => '待支付订单不存在'];
        }

        $channel = $order->channel;

        if ($channel) {
            $channelConfig = PayChannelConfig::where('channel_id', $channel->id)
                ->first();

            if ($channelConfig) {
                $decryptedConfig = app(EncryptionService::class)->decrypt($channelConfig->config);
                $gateway = GatewayFactory::make($channel->code);
                $gateway->closeOrder($order->out_trade_no, $decryptedConfig);
            }
        }

        $order->update(['status' => 2]);

        PayOrderLog::create([
            'order_id' => $order->id,
            'from_status' => 0,
            'to_status' => 2,
            'action' => 'close',
            'remark' => '关闭支付订单',
        ]);

        return ['success' => true, 'message' => '订单已关闭'];
    }

    public function syncOrderStatus(PayOrder $order): array
    {
        Log::info('PayService: syncOrderStatus 开始', [
            'order_no' => $order->order_no,
            'out_trade_no' => $order->out_trade_no,
        ]);

        $channel = $order->channel;

        if (!$channel) {
            return ['success' => false, 'message' => '订单无关联支付渠道'];
        }

        $channelConfig = PayChannelConfig::where('channel_id', $channel->id)
            ->first();

        if (!$channelConfig) {
            return ['success' => false, 'message' => '未找到渠道配置'];
        }

        try {
            $decryptedConfig = app(EncryptionService::class)->decrypt($channelConfig->config);
            $gateway = GatewayFactory::make($channel->code);

            $result = $gateway->queryOrder($order->out_trade_no, $decryptedConfig);

            if (!isset($result['success']) || !$result['success']) {
                return ['success' => false, 'message' => $result['error'] ?? '查询订单状态失败'];
            }

            $oldStatus = $order->status;
            $statusChanged = false;
            $statusText = '';

            $statusMap = [
                'paid' => 1,
                'pending' => 0,
                'closed' => 2,
                'refunded' => 3,
            ];

            $statusTextMap = [
                'paid' => '已支付',
                'pending' => '待支付',
                'closed' => '已关闭',
                'refunded' => '已退款',
            ];

            $gatewayStatus = $result['status'] ?? 'pending';
            $newStatus = $statusMap[$gatewayStatus] ?? $oldStatus;

            if ($newStatus !== $oldStatus) {
                $updateData = ['status' => $newStatus];

                if ($newStatus === 1 && !empty($result['paid_at'])) {
                    try {
                        $paidAt = \Carbon\Carbon::parse($result['paid_at'])->format('Y-m-d H:i:s');
                        $updateData['paid_at'] = $paidAt;
                    } catch (\Throwable $e) {
                        Log::warning('PayService: 解析支付时间失败', ['error' => $e->getMessage()]);
                    }
                }

                if ($result['real_amount'] !== null) {
                    $updateData['real_amount'] = (float) $result['real_amount'];
                }

                if ($newStatus === 1) {
                    $realAmount = (float) ($result['real_amount'] ?? $order->amount);
                    $settlement = app(SettlementService::class)->calculateSettlement($realAmount, $order->project);
                    $updateData['fee_amount'] = $settlement['fee_amount'];
                    $updateData['settlement_amount'] = $settlement['settlement_amount'];

                    app(SettlementService::class)->addSettlement($order->project, $settlement['settlement_amount']);

                    Log::info('PayService: 结算金额已计算', [
                        'order_no' => $order->order_no,
                        'real_amount' => $realAmount,
                        'fee_amount' => $settlement['fee_amount'],
                        'settlement_amount' => $settlement['settlement_amount'],
                    ]);
                }

                $order->update($updateData);
                $statusChanged = true;
                $statusText = $statusTextMap[$gatewayStatus] ?? $gatewayStatus;

                Log::info('PayService: 订单状态变更', [
                    'order_no' => $order->order_no,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'gateway_status' => $gatewayStatus,
                ]);
            }

            return [
                'success' => true,
                'message' => '同步成功',
                'status_changed' => $statusChanged,
                'status_text' => $statusText,
                'trade_state' => $gatewayStatus,
                'old_status' => $oldStatus,
            ];
        } catch (\Throwable $e) {
            Log::error('PayService: syncOrderStatus 异常', [
                'order_no' => $order->order_no,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return ['success' => false, 'message' => '同步异常：' . $e->getMessage()];
        }
    }

    private function getProjectChannelId(int $projectId, int $channelId): ?int
    {
        $projectChannel = PayProjectChannel::where('project_id', $projectId)
            ->where('channel_id', $channelId)
            ->first();

        return $projectChannel?->id;
    }
}
