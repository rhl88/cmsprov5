<?php

namespace App\Apps\CmsproPointshop\Controllers\Admin;

use App\Apps\CmsproPointshop\Services\VirtualItemService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class VirtualItemController extends Controller
{
    protected $service;

    public function __construct(VirtualItemService $service)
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
            'goods_id' => 'required|integer',
            'item_type' => 'required|integer|in:2,3,4',
            'content' => 'required|string',
        ]);
        return response()->json($this->service->store($data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function batchDelete(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array']);
        return response()->json($this->service->batchDelete($data['ids']));
    }

    public function batchImport(Request $request)
    {
        $data = $request->validate([
            'goods_id' => 'required|integer',
            'item_type' => 'required|integer|in:2,3,4',
            'contents' => 'required|array',
            'contents.*' => 'required|string',
        ]);
        return response()->json($this->service->batchImport($data['goods_id'], $data['item_type'], $data['contents']));
    }
}
