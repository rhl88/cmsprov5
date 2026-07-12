<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\RiskRule;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class RiskRuleController
{
    public function index(Request $request)
    {
        $query = RiskRule::orderBy('priority', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('rule_type')) {
            $query->where('rule_type', $request->input('rule_type'));
        }

        $perPage = min($request->input('per_page', 15), 50);
        $paginator = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    public function store(Request $request)
    {
        $request->validate([
            'rule_code' => 'required|string|max:50|unique:app_unilogin_risk_rules,rule_code',
            'rule_name' => 'required|string|max:100',
            'rule_type' => 'required|string|max:50',
            'conditions' => 'required|array',
            'action' => 'required|string|in:block,challenge,log',
            'priority' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $rule = RiskRule::create($request->all());

            return response()->json(ApiResponse::success($rule, '创建成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function update(Request $request, string $id)
    {
        $rule = RiskRule::find($id);

        if (!$rule) {
            return response()->json(ApiResponse::error(40001, '规则不存在'));
        }

        $request->validate([
            'rule_name' => 'nullable|string|max:100',
            'rule_type' => 'nullable|string|max:50',
            'conditions' => 'nullable|array',
            'action' => 'nullable|string|in:block,challenge,log',
            'priority' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $rule->fill($request->all());
        $rule->save();

        return response()->json(ApiResponse::success($rule, '更新成功'));
    }

    public function destroy(string $id)
    {
        $rule = RiskRule::find($id);

        if (!$rule) {
            return response()->json(ApiResponse::error(40001, '规则不存在'));
        }

        $rule->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
