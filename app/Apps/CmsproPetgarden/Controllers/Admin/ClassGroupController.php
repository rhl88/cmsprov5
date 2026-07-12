<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ClassGroup;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ClassGroupController extends Controller
{
    public function index(Request $request)
    {
        $query = ClassGroup::with(['classModel']);

        if ($request->filled('class_id') && $request->input('class_id') !== '') {
            $query->where('class_id', $request->input('class_id'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => 'required|integer|exists:app_cmspro_petgarden_classes,id',
            'name'     => 'required|string|max:50',
        ]);

        $group = ClassGroup::create($data);
        return response()->json(ApiResponse::success($group, '创建成功'));
    }

    public function show(int $id)
    {
        $group = ClassGroup::with(['classModel'])->find($id);
        if (!$group) {
            return response()->json(ApiResponse::error(40401, '分组不存在'));
        }
        return response()->json(ApiResponse::success($group));
    }

    public function update(Request $request, int $id)
    {
        $group = ClassGroup::find($id);
        if (!$group) {
            return response()->json(ApiResponse::error(40401, '分组不存在'));
        }

        $data = $request->validate([
            'class_id' => 'sometimes|integer|exists:app_cmspro_petgarden_classes,id',
            'name'     => 'sometimes|string|max:50',
        ]);

        $group->update($data);
        return response()->json(ApiResponse::success($group, '更新成功'));
    }

    public function destroy(int $id)
    {
        $group = ClassGroup::find($id);
        if (!$group) {
            return response()->json(ApiResponse::error(40401, '分组不存在'));
        }

        $group->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
