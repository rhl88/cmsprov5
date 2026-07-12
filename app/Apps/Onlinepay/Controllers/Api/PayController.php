<?php

namespace App\Apps\Onlinepay\Controllers\Api;

use App\Apps\Onlinepay\Requests\CloseOrderRequest;
use App\Apps\Onlinepay\Requests\CreateOrderRequest;
use App\Apps\Onlinepay\Requests\QueryOrderRequest;
use App\Apps\Onlinepay\Services\PayService;
use App\Http\Controllers\Controller;

class PayController extends Controller
{
    public function create(CreateOrderRequest $request)
    {
        $data = $request->validated();
        $data['client_ip'] = $data['client_ip'] ?? $request->ip();

        $result = app(PayService::class)->createOrder($data);

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'] ?? '',
            'data' => $result['success'] ? [
                'order_no' => $result['order_no'],
                'pay_url' => $result['pay_url'],
                'qr_code' => $result['qr_code'],
            ] : null,
        ]);
    }

    public function query(QueryOrderRequest $request)
    {
        $result = app(PayService::class)->queryOrder($request->validated('order_no'));

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'] ?? '',
            'data' => $result['order'] ?? null,
        ]);
    }

    public function close(CloseOrderRequest $request)
    {
        $result = app(PayService::class)->closeOrder($request->validated('order_no'));

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'] ?? '',
        ]);
    }
}
