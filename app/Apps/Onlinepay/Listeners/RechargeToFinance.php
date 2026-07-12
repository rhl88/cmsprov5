<?php

namespace App\Apps\Onlinepay\Listeners;

use App\Apps\Finance\Models\CurrencyType;
use App\Apps\Finance\Services\AccountService;
use App\Apps\Onlinepay\Events\OrderPaid;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RechargeToFinance
{
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        if ($order->type !== 'recharge') {
            return;
        }

        $lockKey = 'onlinepay:recharge_lock:' . $order->order_no;
        if (!Cache::add($lockKey, 1, 60)) {
            Log::warning('充值到资金账户跳过：并发锁已存在', [
                'order_no' => $order->order_no,
            ]);

            return;
        }

        try {
            $cnyType = CurrencyType::where('code', 'cny')->where('status', 1)->first();

            if (!$cnyType) {
                Log::error('充值到资金账户失败：未找到启用的人民币资金类型', [
                    'order_no' => $order->order_no,
                ]);

                return;
            }

            $accountService = app(AccountService::class);
            $accountService->recharge(
                $order->user_id,
                $cnyType->id,
                (float) $order->real_amount,
                'onlinepay.recharge',
                $order->order_no,
                '在线充值，订单号：' . $order->order_no
            );

            Log::info('充值到资金账户成功', [
                'order_no' => $order->order_no,
                'user_id' => $order->user_id,
                'amount' => $order->real_amount,
            ]);
        } catch (\Throwable $e) {
            Log::error('充值到资金账户异常', [
                'order_no' => $order->order_no,
                'user_id' => $order->user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
