<?php

namespace App\Apps\Points\Controllers\Admin;

use App\Apps\Points\Services\RuleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RuleController extends Controller
{
    protected $service;

    public function __construct(RuleService $service)
    {
        $this->service = $service;
    }

    /**
     * 规则列表
     */
    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    /**
     * 所有启用规则（下拉选择用）
     */
    public function all()
    {
        return response()->json(
            ApiResponse::success($this->service->getAll())
        );
    }

    /**
     * 创建规则
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'event' => 'required|string|max:50',
            'points_type_id' => 'required|integer',
            'amount' => 'required|integer',
            'daily_limit' => 'nullable|integer|min:0',
            'interval_seconds' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            return response()->json($this->service->store($data));
        } catch (\InvalidArgumentException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /**
     * 规则详情
     */
    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    /**
     * 更新规则
     */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'points_type_id' => 'required|integer',
            'amount' => 'required|integer',
            'daily_limit' => 'nullable|integer|min:0',
            'interval_seconds' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->update($id, $data));
    }

    /**
     * 删除规则
     */
    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    /**
     * 批量删除规则
     */
    public function batchDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer',
        ]);

        return response()->json($this->service->batchDestroy($data['ids']));
    }

    /**
     * 更新规则状态
     */
    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }
}
