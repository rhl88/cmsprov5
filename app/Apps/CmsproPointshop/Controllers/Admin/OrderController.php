<?php

namespace App\Apps\CmsproPointshop\Controllers\Admin;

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
        return response()->json($this->service->getList($request->all()));
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function complete(int $id)
    {
        return response()->json($this->service->complete($id));
    }

    public function ship(Request $request, int $id)
    {
        $data = $request->validate([
            'shipping_company' => 'required|string|max:50',
            'shipping_no' => 'required|string|max:50',
        ]);
        return response()->json($this->service->ship($id, $data));
    }

    public function verify(Request $request, int $id)
    {
        $data = $request->validate([
            'remark' => 'nullable|string|max:500',
        ]);
        return response()->json($this->service->verify($id, $data['remark'] ?? ''));
    }

    public function cancel(int $id)
    {
        return response()->json($this->service->cancel($id));
    }
}
