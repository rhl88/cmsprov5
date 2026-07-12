<?php

namespace App\Apps\Onlinepay;

use App\Services\HookManager;
use Illuminate\Support\Facades\Log;

class Hooks
{
    public function register(HookManager $hooks): void
    {
        $hooks->registerFilter('admin.sidebar.menu', function ($menu) {
            return $menu;
        }, 10, 'onlinepay');

        $hooks->registerAction('onlinepay.order_created', function ($order) {
            Log::info('在线支付订单创建', ['order_no' => $order->order_no]);
        }, 10, 'onlinepay');

        $hooks->registerAction('onlinepay.order_paid', function ($order) {
            Log::info('在线支付订单完成', ['order_no' => $order->order_no]);
        }, 10, 'onlinepay');
    }
}
