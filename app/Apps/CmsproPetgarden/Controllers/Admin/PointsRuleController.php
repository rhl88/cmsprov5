<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\PointsRule;
use App\Apps\CmsproPetgarden\Services\PointsService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PointsRuleController extends Controller
{
    public function __construct(
        private PointsService $pointsService
    ) {}

    public function index(Request $request)
    {
        $query = PointsRule::query();

        if ($request->filled('scope')) {
            $query->where('scope', $request->input('scope'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $query->orderByDesc('id');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:50',
            'type'        => 'required|string|in:add,reduce',
            'points'      => 'required|integer|min:1',
            'experience'  => 'nullable|integer|min:0',
            'happiness'   => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
            'scope'       => 'required|string|in:school,family',
            'creator_id'  => 'nullable|integer',
            'status'      => 'nullable|integer|in:0,1',
        ]);

        $rule = $this->pointsService->createPointsRule($data);

        return response()->json(ApiResponse::success($rule, '创建成功'));
    }

    public function show(int $id)
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return response()->json(ApiResponse::error(40401, '积分规则不存在'));
        }

        return response()->json(ApiResponse::success($rule));
    }

    public function update(Request $request, int $id)
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return response()->json(ApiResponse::error(40401, '积分规则不存在'));
        }

        $data = $request->validate([
            'name'        => 'required|string|max:50',
            'type'        => 'required|string|in:add,reduce',
            'points'      => 'required|integer|min:1',
            'experience'  => 'nullable|integer|min:0',
            'happiness'   => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
            'scope'       => 'required|string|in:school,family',
            'status'      => 'nullable|integer|in:0,1',
        ]);

        $rule = $this->pointsService->updatePointsRule($id, $data);

        return response()->json(ApiResponse::success($rule, '更新成功'));
    }

    public function destroy(int $id)
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return response()->json(ApiResponse::error(40401, '积分规则不存在'));
        }

        $this->pointsService->deletePointsRule($id);

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return response()->json(ApiResponse::error(40401, '积分规则不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $rule->update(['status' => $data['status']]);

        return response()->json(ApiResponse::success($rule, '状态更新成功'));
    }
}
