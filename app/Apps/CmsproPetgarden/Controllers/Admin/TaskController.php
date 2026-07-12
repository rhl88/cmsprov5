<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\Task;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $query = Task::with(['parent', 'category', 'reward']);

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('parent_id') && $request->input('parent_id') !== '') {
            $query->where('parent_id', $request->input('parent_id'));
        }

        if ($request->filled('category_id') && $request->input('category_id') !== '') {
            $query->where('category_id', $request->input('category_id'));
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
            'parent_id'        => 'required|integer|exists:app_cmspro_petgarden_parents,id',
            'name'             => 'required|string|max:100',
            'description'      => 'nullable|string',
            'category_id'      => 'nullable|integer|exists:app_cmspro_petgarden_task_categories,id',
            'image_url'        => 'nullable|string|max:500',
            'cycle_type'       => 'required|string|in:once,daily,daily_multi,weekly,monthly',
            'cycle_details'    => 'nullable|array',
            'base_duration'    => 'nullable|integer',
            'status'           => 'nullable|integer|in:0,1',
            'visible_students' => 'nullable|array',
            'limit_enabled'    => 'nullable|integer|in:0,1',
            'max_claim_count'  => 'nullable|integer|min:0',
        ]);

        if (isset($data['cycle_details']) && is_array($data['cycle_details'])) {
            $data['cycle_details'] = json_encode($data['cycle_details']);
        }
        if (isset($data['visible_students']) && is_array($data['visible_students'])) {
            $data['visible_students'] = json_encode($data['visible_students']);
        }

        $task = Task::create($data);
        return response()->json(ApiResponse::success($task, '创建成功'));
    }

    public function show(int $id)
    {
        $task = Task::with(['parent', 'category', 'reward', 'rewardLadders', 'assignments', 'completions'])->find($id);
        if (!$task) {
            return response()->json(ApiResponse::error(40401, '任务不存在'));
        }
        return response()->json(ApiResponse::success($task));
    }

    public function update(Request $request, int $id)
    {
        $task = Task::find($id);
        if (!$task) {
            return response()->json(ApiResponse::error(40401, '任务不存在'));
        }

        $data = $request->validate([
            'parent_id'        => 'sometimes|integer|exists:app_cmspro_petgarden_parents,id',
            'name'             => 'sometimes|string|max:100',
            'description'      => 'nullable|string',
            'category_id'      => 'nullable|integer|exists:app_cmspro_petgarden_task_categories,id',
            'image_url'        => 'nullable|string|max:500',
            'cycle_type'       => 'sometimes|string|in:once,daily,daily_multi,weekly,monthly',
            'cycle_details'    => 'nullable|array',
            'base_duration'    => 'nullable|integer',
            'status'           => 'nullable|integer|in:0,1',
            'visible_students' => 'nullable|array',
            'limit_enabled'    => 'nullable|integer|in:0,1',
            'max_claim_count'  => 'nullable|integer|min:0',
        ]);

        if (isset($data['cycle_details']) && is_array($data['cycle_details'])) {
            $data['cycle_details'] = json_encode($data['cycle_details']);
        }
        if (isset($data['visible_students']) && is_array($data['visible_students'])) {
            $data['visible_students'] = json_encode($data['visible_students']);
        }

        $task->update($data);
        return response()->json(ApiResponse::success($task, '更新成功'));
    }

    public function destroy(int $id)
    {
        $task = Task::find($id);
        if (!$task) {
            return response()->json(ApiResponse::error(40401, '任务不存在'));
        }

        $task->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $task = Task::find($id);
        if (!$task) {
            return response()->json(ApiResponse::error(40401, '任务不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $task->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($task, '状态更新成功'));
    }
}
