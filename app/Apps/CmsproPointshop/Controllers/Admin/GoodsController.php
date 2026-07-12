<?php

namespace App\Apps\CmsproPointshop\Controllers\Admin;

use App\Apps\CmsproPointshop\Services\GoodsService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class GoodsController extends Controller
{
    protected $service;

    public function __construct(GoodsService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json($this->service->getList($request->all()));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'nullable|integer',
            'name' => 'required|string|max:100',
            'cover' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'description' => 'nullable|string',
            'goods_type' => 'required|integer|in:1,2,3,4,5',
            'price_type' => 'required|integer|in:1,2,3',
            'points_price' => 'nullable|integer|min:0',
            'cash_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);
        return response()->json($this->service->store($data));
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'category_id' => 'nullable|integer',
            'name' => 'sometimes|string|max:100',
            'cover' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'description' => 'nullable|string',
            'goods_type' => 'sometimes|integer|in:1,2,3,4,5',
            'price_type' => 'sometimes|integer|in:1,2,3',
            'points_price' => 'nullable|integer|min:0',
            'cash_price' => 'nullable|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);
        return response()->json($this->service->update($id, $data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|integer|in:0,1']);
        return response()->json($this->service->updateStatus($id, $data['status']));
    }

    public function batchDelete(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array']);
        return response()->json($this->service->batchDelete($data['ids']));
    }
}
