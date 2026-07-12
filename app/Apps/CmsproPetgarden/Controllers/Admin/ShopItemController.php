<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ShopItem;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShopItemController extends Controller
{
    public function index(Request $request)
    {
        $query = ShopItem::with(['category']);

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('category_id') && $request->input('category_id') !== '') {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('source') && $request->input('source') !== '') {
            $query->where('source', $request->input('source'));
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'category_id'     => 'nullable|integer',
            'type'            => 'nullable|string|max:30',
            'price'           => 'required|integer|min:0',
            'stock'           => 'nullable|integer',
            'status'          => 'nullable|string|in:available,unavailable',
            'is_pet_supplies' => 'nullable|integer|in:0,1',
            'mood_increase'   => 'nullable|integer',
            'hunger_increase' => 'nullable|integer',
            'description'     => 'nullable|string',
            'image'           => 'nullable|string|max:500',
            'source'          => 'required|string|in:school,family',
            'creator_id'      => 'nullable|integer',
        ]);

        $item = ShopItem::create($data);
        return response()->json(ApiResponse::success($item, '创建成功'));
    }

    public function show(int $id)
    {
        $item = ShopItem::with(['category'])->find($id);
        if (!$item) {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }
        return response()->json(ApiResponse::success($item));
    }

    public function update(Request $request, int $id)
    {
        $item = ShopItem::find($id);
        if (!$item) {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $data = $request->validate([
            'name'            => 'sometimes|string|max:100',
            'category_id'     => 'nullable|integer',
            'type'            => 'nullable|string|max:30',
            'price'           => 'sometimes|integer|min:0',
            'stock'           => 'nullable|integer',
            'status'          => 'nullable|string|in:available,unavailable',
            'is_pet_supplies' => 'nullable|integer|in:0,1',
            'mood_increase'   => 'nullable|integer',
            'hunger_increase' => 'nullable|integer',
            'description'     => 'nullable|string',
            'image'           => 'nullable|string|max:500',
            'source'          => 'sometimes|string|in:school,family',
            'creator_id'      => 'nullable|integer',
        ]);

        $item->update($data);
        return response()->json(ApiResponse::success($item, '更新成功'));
    }

    public function destroy(int $id)
    {
        $item = ShopItem::find($id);
        if (!$item) {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $item->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $item = ShopItem::find($id);
        if (!$item) {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $data = $request->validate([
            'status' => 'required|string|in:available,unavailable',
        ]);

        $item->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($item, '状态更新成功'));
    }
}
