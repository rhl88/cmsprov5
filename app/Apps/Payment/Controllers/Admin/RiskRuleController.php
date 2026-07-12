<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\RiskIpBlacklist;
use App\Apps\Payment\Models\RiskRule;
use App\Apps\Payment\Services\RiskEngine;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RiskRuleController extends Controller
{
    public function index()
    {
        return view('payment::risk.rules');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|in:amount_limit,frequency,ip_blacklist,device',
            'config' => 'required|array',
            'action' => 'required|string|in:captcha,review,reject',
            'priority' => 'nullable|integer',
            'project_id' => 'nullable|integer',
            'status' => 'nullable|integer',
        ]);

        try {
            $rule = RiskRule::create($request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'type' => 'nullable|string|in:amount_limit,frequency,ip_blacklist,device',
            'config' => 'nullable|array',
            'action' => 'nullable|string|in:captcha,review,reject',
            'priority' => 'nullable|integer',
            'status' => 'nullable|integer',
        ]);

        try {
            $rule = RiskRule::findOrFail($id);
            $rule->update($request->only(['name', 'type', 'config', 'action', 'priority', 'status']));

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule->fresh()]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $rule = RiskRule::findOrFail($id);
            $rule->delete();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        try {
            $rule = RiskRule::findOrFail($id);
            $rule->status = $request->input('status');
            $rule->save();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $query = RiskRule::query();

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('priority', 'desc')
                ->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $paginator->items(),
                    'pagination' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'page_size' => $paginator->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function logs(Request $request)
    {
        try {
            $query = \App\Apps\Payment\Models\RiskRuleLog::with(['rule']);

            if ($request->filled('rule_id')) {
                $query->where('rule_id', $request->input('rule_id'));
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $paginator->items(),
                    'pagination' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'page_size' => $paginator->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function blacklist(Request $request)
    {
        try {
            $query = RiskIpBlacklist::query();

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $paginator->items(),
                    'pagination' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'page_size' => $paginator->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function addBlacklist(Request $request)
    {
        $request->validate([
            'ip' => 'required|string|max:45',
            'type' => 'nullable|string|max:20',
            'reason' => 'nullable|string|max:255',
            'expired_at' => 'nullable|string',
        ]);

        try {
            $blacklist = RiskIpBlacklist::create($request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $blacklist]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function deleteBlacklist($id)
    {
        try {
            $item = RiskIpBlacklist::findOrFail($id);
            $item->delete();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
