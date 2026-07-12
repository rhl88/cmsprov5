<?php

namespace App\Apps\Onlinepay\Listeners;

use App\Apps\Finance\Models\CurrencyType;
use App\Apps\Finance\Services\AccountService;
use App\Apps\Onlinepay\Events\RefundCompleted;
use App\Enums\AppStatus;
use App\Models\AppModel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RefundDeductFinance
{
    public function handle(RefundCompleted $event): void
    {
        $financeApp = AppModel::where('app_id', 'finance')->first();
        if (! $financeApp || $financeApp->status !== AppStatus::ENABLED) {
            return;
        }

        $refund = $event->refund;
        $order = $refund->order;

        if (! $order || $order->type !== 'recharge') {
            return;
        }

        $lockKey = 'onlinepay:refund_deduct_lock:' . $refund->refund_no;
        if (!Cache::add($lockKey, 1, 60)) {
            Log::warning('退款扣减资金账户跳过：并发锁已存在', [
                'refund_no' => $refund->refund_no,
            ]);

            return;
        }

        try {
            $cnyType = CurrencyType::where('code', 'cny')->where('status', 1)->first();

            if (! $cnyType) {
                Log::error('退款扣减资金账户失败：未找到启用的人民币资金类型', [
                    'refund_no' => $refund->refund_no,
                ]);

                return;
            }

            $accountService = app(AccountService::class);
            $accountService->deduct(
                $order->user_id,
                $cnyType->id,
                (float) $refund->refund_amount,
                'onlinepay.refund',
                $refund->refund_no,
                '退款扣款，退款单号：' . $refund->refund_no
            );

            Log::info('退款扣减资金账户成功', [
                'refund_no' => $refund->refund_no,
                'order_no' => $order->order_no,
                'user_id' => $order->user_id,
                'amount' => $refund->refund_amount,
            ]);
        } catch (\Throwable $e) {
            Log::error('退款扣减资金账户异常', [
                'refund_no' => $refund->refund_no,
                'order_no' => $order->order_no,
                'user_id' => $order->user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
