<?php

namespace App\Apps\CmsproPointshop\Controllers\User;

use App\Apps\CmsproPointshop\Services\OrderService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class OrderController extends Controller
{
    protected $service;

    public function __construct(OrderService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $userId = auth()->id();
        return response()->json($this->service->getUserOrders($userId, $request->all()));
    }

    public function show(int $id)
    {
        $userId = auth()->id();
        return response()->json($this->service->showForUser($id, $userId));
    }

    public function exchange(Request $request)
    {
        $data = $request->validate([
            'goods_id' => 'required|integer',
            'receiver_name' => 'nullable|string|max:50',
            'receiver_phone' => 'nullable|string|max:20',
            'receiver_address' => 'nullable|string|max:255',
            'remark' => 'nullable|string|max:255',
        ]);

        $userId = auth()->id();
        return response()->json($this->service->exchange($userId, $data['goods_id'], $data));
    }
}
