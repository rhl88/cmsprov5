<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\EggRecord;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EggRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = EggRecord::with(['student', 'petType']);

        if ($request->filled('student_id') && $request->input('student_id') !== '') {
            $query->where('student_id', $request->input('student_id'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function show(int $id)
    {
        $record = EggRecord::with(['student', 'petType'])->find($id);
        if (!$record) {
            return response()->json(ApiResponse::error(40401, '记录不存在'));
        }
        return response()->json(ApiResponse::success($record));
    }
}
