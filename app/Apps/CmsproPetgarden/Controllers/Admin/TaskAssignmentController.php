<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\TaskAssignment;
use App\Apps\CmsproPetgarden\Models\TaskCompletion;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TaskAssignmentController extends Controller
{
    /**
     * 任务分配列表
     */
    public function index(Request $request)
    {
        $query = TaskAssignment::with(['task', 'student']);

        if ($request->filled('task_id') && $request->input('task_id') !== '') {
            $query->where('task_id', $request->input('task_id'));
        }

        if ($request->filled('student_id') && $request->input('student_id') !== '') {
            $query->where('student_id', $request->input('student_id'));
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 任务完成记录列表
     */
    public function completions(Request $request)
    {
        $query = TaskCompletion::with(['task', 'student']);

        if ($request->filled('task_id') && $request->input('task_id') !== '') {
            $query->where('task_id', $request->input('task_id'));
        }

        if ($request->filled('student_id') && $request->input('student_id') !== '') {
            $query->where('student_id', $request->input('student_id'));
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 审核任务完成
     */
    public function reviewCompletion(Request $request, int $id)
    {
        $completion = TaskCompletion::find($id);
        if (!$completion) {
            return response()->json(ApiResponse::error(40401, '完成记录不存在'));
        }

        $data = $request->validate([
            'status' => 'required|string|in:approved,rejected',
        ]);

        $completion->update([
            'status'      => $data['status'],
            'reviewer_id' => auth()->id(),
            'review_time' => now()->format('Y-m-d H:i:s'),
        ]);

        return response()->json(ApiResponse::success($completion, '审核成功'));
    }
}
