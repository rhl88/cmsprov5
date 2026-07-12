<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\Grade;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $query = Grade::query();

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:30',
            'sort'   => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $grade = Grade::create($data);
        return response()->json(ApiResponse::success($grade, '创建成功'));
    }

    public function show(int $id)
    {
        $grade = Grade::find($id);
        if (!$grade) {
            return response()->json(ApiResponse::error(40401, '年级不存在'));
        }
        return response()->json(ApiResponse::success($grade));
    }

    public function update(Request $request, int $id)
    {
        $grade = Grade::find($id);
        if (!$grade) {
            return response()->json(ApiResponse::error(40401, '年级不存在'));
        }

        $data = $request->validate([
            'name'   => 'required|string|max:30',
            'sort'   => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $grade->update($data);
        return response()->json(ApiResponse::success($grade, '更新成功'));
    }

    public function destroy(int $id)
    {
        $grade = Grade::find($id);
        if (!$grade) {
            return response()->json(ApiResponse::error(40401, '年级不存在'));
        }

        $grade->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $grade = Grade::find($id);
        if (!$grade) {
            return response()->json(ApiResponse::error(40401, '年级不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $grade->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($grade, '状态更新成功'));
    }
}
