<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ShopRecord;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShopRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = ShopRecord::with(['student', 'shopItem']);

        if ($request->filled('student_id') && $request->input('student_id') !== '') {
            $query->where('student_id', $request->input('student_id'));
        }

        if ($request->filled('item_id') && $request->input('item_id') !== '') {
            $query->where('item_id', $request->input('item_id'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function show(int $id)
    {
        $record = ShopRecord::with(['student', 'shopItem'])->find($id);
        if (!$record) {
            return response()->json(ApiResponse::error(40401, '记录不存在'));
        }
        return response()->json(ApiResponse::success($record));
    }
}
