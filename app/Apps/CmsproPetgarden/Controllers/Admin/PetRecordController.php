<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\PetRecord;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PetRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = PetRecord::with(['pet']);

        if ($request->filled('pet_id') && $request->input('pet_id') !== '') {
            $query->where('pet_id', $request->input('pet_id'));
        }

        if ($request->filled('type') && $request->input('type') !== '') {
            $query->where('type', $request->input('type'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function show(int $id)
    {
        $record = PetRecord::with(['pet'])->find($id);
        if (!$record) {
            return response()->json(ApiResponse::error(40401, '记录不存在'));
        }
        return response()->json(ApiResponse::success($record));
    }
}
