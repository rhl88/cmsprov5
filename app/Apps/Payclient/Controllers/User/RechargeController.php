<?php

namespace App\Apps\Payclient\Controllers\User;

use App\Apps\Finance\Models\CurrencyType;
use App\Apps\Payclient\Models\PayClientOrder;
use App\Apps\Payclient\Services\ConfigService;
use App\Apps\Payclient\Services\OrderService;
use App\Apps\Payclient\Services\PaymentClientService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class RechargeController extends Controller
{
    public function __construct(
        private ConfigService $configService,
    ) {}

    public function index()
    {
        if (!$this->configService->isConfigured()) {
            return view('payclient::User.not-configured');
        }

        if (!$this->configService->checkDependencies()) {
            return view('payclient::User.not-configured');
        }

        return view('payclient::User.recharge');
    }

    public function channels()
    {
        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置'], 403);
        }

        $clientService = app(PaymentClientService::class);
        $result = $clientService->getEnabledChannels();

        if (!$result['success']) {
            return response()->json(['code' => 0, 'data' => []]);
        }

        return response()->json(['code' => 0, 'data' => $result['data']]);
    }

    public function currencyTypes()
    {
        if (!$this->configService->checkDependencies()) {
            return response()->json(['code' => 0, 'data' => []]);
        }

        $types = CurrencyType::where('status', 1)
            ->orderBy('sort')
            ->get(['id', 'name', 'code', 'symbol']);

        return response()->json(['code' => 0, 'data' => $types]);
    }

    public function create(Request $request)
    {
        Log::info('Payclient RechargeController: create 收到请求', [
            'input' => $request->all(),
            'user_id' => auth()->id(),
            'ip' => $request->ip(),
        ]);

        if (!$this->configService->isConfigured()) {
            return response()->json(['code' => 1001, 'message' => '支付服务未配置，请联系管理员完成对接'], 403);
        }

        if (!$this->configService->checkDependencies()) {
            $missing = implode('、', $this->configService->getMissingDependencies());
            return response()->json(['code' => 1002, "message" => "依赖应用未安装或未启用（{$missing}），无法充值"], 403);
        }

        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01|max:50000',
                'pay_method' => 'required|string',
                'currency_type_id' => 'required|integer',
            ]);

            $currencyType = CurrencyType::where('id', $validated['currency_type_id'])
                ->where('status', 1)
                ->first();

            if (!$currencyType) {
                return response()->json(['code' => 400, 'message' => '资金类型不存在或已禁用'], 400);
            }

            $user = auth()->user();
            $outTradeNo = 'RCH' . $user->id . '_' . time() . '_' . mt_rand(1000, 9999);

            $application = \App\Apps\Payclient\Models\PayClientApplication::first();
            $callbackUrl = $application ? $application->callback_url : url('/user/payclient/orders');
            $paymentServerUrl = config('apps.payclient.server_url', url('/'));
            $notifyUrl = rtrim($paymentServerUrl, '/') . '/api/payment/v1/notify/' . ($validated['pay_method'] ?? 'wechat');

            Log::info('Payclient RechargeController: 准备调用 OrderService', [
                'out_trade_no' => $outTradeNo,
                'amount' => (float) $validated['amount'],
                'pay_method' => $validated['pay_method'],
                'notify_url' => $notifyUrl,
                'callback_url' => $callbackUrl,
                'has_application' => $application !== null,
            ]);

            $orderService = app(OrderService::class);
            $result = $orderService->createOrder([
                'out_trade_no' => $outTradeNo,
                'amount' => (float) $validated['amount'],
                'pay_method' => $validated['pay_method'],
                'subject' => '账户充值',
                'body' => '用户自助充值 - ' . $currencyType->name,
                'user_id' => $user->id,
                'currency_type_id' => $currencyType->id,
                'notify_url' => $notifyUrl,
                'callback_url' => $callbackUrl,
            ]);

            Log::info('Payclient RechargeController: OrderService 返回', [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? '',
                'has_pay_url' => !empty($result['data']['pay_url']),
                'has_qr_code' => !empty($result['data']['qr_code']),
            ]);

            Log::info('Payclient RechargeController: create 订单创建完成', [
                'out_trade_no' => $outTradeNo,
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? '',
                'has_order_no' => !empty($result['data']['order_no']),
                'has_pay_url' => !empty($result['data']['pay_url']),
                'has_local_order' => !empty($result['data']['local_order']),
                'local_order_id' => $result['data']['local_order']->id ?? null,
            ]);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message']], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '订单创建成功',
                'data' => [
                    'out_trade_no' => $outTradeNo,
                    'pay_url' => $result['data']['pay_url'] ?? null,
                    'qr_code' => $result['data']['qr_code'] ?? null,
                    'order_no' => $result['data']['order_no'] ?? '',
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['code' => 422, 'message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Payclient RechargeController: create 异常', [
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function status(Request $request)
    {
        $outTradeNo = $request->input('out_trade_no');
        $user = auth()->user();

        Log::info('Payclient RechargeController: status 查询开始', [
            'out_trade_no' => $outTradeNo,
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $order = PayClientOrder::where('out_trade_no', $outTradeNo)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            Log::warning('Payclient RechargeController: status 订单不存在', [
                'out_trade_no' => $outTradeNo,
                'user_id' => $user->id,
            ]);

            return response()->json(['code' => 1, 'message' => '订单不存在']);
        }

        $localStatus = $order->status;
        $localPaidAt = $order->paid_at;

        Log::info('Payclient RechargeController: status 本地订单信息', [
            'out_trade_no' => $outTradeNo,
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'local_status' => $localStatus,
            'local_status_text' => $this->getStatusText($localStatus),
            'amount' => $order->amount,
            'real_amount' => $order->real_amount,
            'paid_at' => $localPaidAt ? $localPaidAt->format('Y-m-d H:i:s') : null,
            'create_time' => $order->created_at ? $order->created_at->format('Y-m-d H:i:s') : null,
        ]);

        if ($localStatus == PayClientOrder::STATUS_PENDING) {
            Log::info('Payclient RechargeController: status 本地为待支付，开始同步服务端', [
                'out_trade_no' => $outTradeNo,
                'local_status' => $localStatus,
            ]);

            try {
                $orderService = app(OrderService::class);
                $syncResult = $orderService->syncOrderStatus($outTradeNo);

                Log::info('Payclient RechargeController: status 服务端同步结果', [
                    'out_trade_no' => $outTradeNo,
                    'sync_success' => $syncResult['success'] ?? false,
                    'sync_message' => $syncResult['message'] ?? '',
                    'server_data' => $syncResult['data'] ?? null,
                ]);

                if ($syncResult['success']) {
                    $order->refresh();
                    $newStatus = $order->status;

                    if ($newStatus !== $localStatus) {
                        Log::info('Payclient RechargeController: status 状态已更新', [
                            'out_trade_no' => $outTradeNo,
                            'old_status' => $localStatus,
                            'new_status' => $newStatus,
                            'old_status_text' => $this->getStatusText($localStatus),
                            'new_status_text' => $this->getStatusText($newStatus),
                            'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : null,
                        ]);
                    } else {
                        Log::info('Payclient RechargeController: status 状态未变化', [
                            'out_trade_no' => $outTradeNo,
                            'status' => $newStatus,
                        ]);
                    }
                } else {
                    Log::warning('Payclient RechargeController: status 服务端同步失败', [
                        'out_trade_no' => $outTradeNo,
                        'error' => $syncResult['message'] ?? '未知错误',
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Payclient RechargeController: status 同步异常', [
                    'out_trade_no' => $outTradeNo,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        $finalStatus = $order->fresh()->status;

        Log::info('Payclient RechargeController: status 最终返回', [
            'out_trade_no' => $outTradeNo,
            'final_status' => $finalStatus,
            'final_status_text' => $this->getStatusText($finalStatus),
            'amount' => $order->amount,
            'real_amount' => $order->real_amount,
            'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : null,
        ]);

        return response()->json([
            'code' => 0,
            'data' => [
                'out_trade_no' => $order->out_trade_no,
                'status' => $finalStatus,
                'amount' => (float) $order->amount,
                'real_amount' => $order->real_amount ? (float) $order->real_amount : null,
                'pay_method' => $order->pay_method,
                'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : null,
            ],
        ]);
    }

    private function getStatusText(int $status): string
    {
        return match ($status) {
            PayClientOrder::STATUS_PENDING => '待支付',
            PayClientOrder::STATUS_PAID => '已支付',
            PayClientOrder::STATUS_CLOSED => '已关闭',
            PayClientOrder::STATUS_FULL_REFUND, PayClientOrder::STATUS_PARTIAL_REFUND => '已退款',
            default => '未知(' . $status . ')',
        };
    }
}
