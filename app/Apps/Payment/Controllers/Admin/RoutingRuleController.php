<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayRoutingRule;
use App\Apps\Payment\Services\RoutingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RoutingRuleController extends Controller
{
    public function index()
    {
        return view('payment::routing.index');
    }

    public function form()
    {
        return view('payment::routing.form');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'project_id' => 'nullable|integer',
            'priority' => 'nullable|integer',
            'weight' => 'nullable|integer',
            'pay_method' => 'nullable|string|max:50',
            'amount_min' => 'nullable|numeric',
            'amount_max' => 'nullable|numeric',
            'time_start' => 'nullable|string',
            'time_end' => 'nullable|string',
            'status' => 'nullable|integer',
        ]);

        try {
            $routingService = app(RoutingService::class);

            if (empty($request->input('pay_method')) && empty($request->input('channel_id'))) {
                $rules = $routingService->createRulesForAllChannels($request->all());

                return response()->json([
                    'code' => 0,
                    'message' => '已为所有启用渠道创建路由规则，共 ' . count($rules) . ' 条',
                    'data' => $rules,
                ]);
            }

            $rule = $routingService->createRule($request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'priority' => 'nullable|integer',
            'weight' => 'nullable|integer',
            'pay_method' => 'nullable|string|max:50',
            'amount_min' => 'nullable|numeric',
            'amount_max' => 'nullable|numeric',
            'time_start' => 'nullable|string',
            'time_end' => 'nullable|string',
            'status' => 'nullable|integer',
        ]);

        try {
            $rule = app(RoutingService::class)->updateRule((int) $id, $request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function destroy($id)
    {
        try {
            app(RoutingService::class)->deleteRule((int) $id);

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
            $rule = PayRoutingRule::findOrFail($id);
            $rule->status = $request->input('status');
            $rule->save();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function updateSort(Request $request)
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|integer',
            'items.*.priority' => 'required|integer',
        ]);

        try {
            foreach ($request->input('items') as $item) {
                PayRoutingRule::where('id', $item['id'])->update(['priority' => $item['priority']]);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $query = PayRoutingRule::with(['project', 'channel']);

            if ($request->filled('project_id')) {
                $query->where('project_id', $request->input('project_id'));
            }
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('priority', 'desc')
                ->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            $items = collect($paginator->items())->map(function ($rule) {
                $item = $rule->toArray();
                $item['project_name'] = $rule->project ? $rule->project->name : '-';
                $item['channel_name'] = $rule->channel ? $rule->channel->name : '-';

                $payMethodMap = [
                    'wechat' => '微信支付',
                    'alipay' => '支付宝',
                    'unionpay' => '银联支付',
                    'qqpay' => 'QQ钱包',
                    'kuaishou' => '快手支付',
                    'baidu' => '百度支付',
                    'meituan' => '美团支付',
                    'bestpay' => '翼支付',
                ];
                $item['pay_method_text'] = !empty($item['pay_method'])
                    ? ($payMethodMap[$item['pay_method']] ?? $item['pay_method'])
                    : '不限';

                $min = $item['amount_min'];
                $max = $item['amount_max'];
                if ($min && $max) {
                    $item['amount_range'] = number_format($min, 2) . ' - ' . number_format($max, 2);
                } elseif ($min) {
                    $item['amount_range'] = '≥' . number_format($min, 2);
                } elseif ($max) {
                    $item['amount_range'] = '≤' . number_format($max, 2);
                } else {
                    $item['amount_range'] = '不限';
                }

                return $item;
            })->values()->toArray();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $items,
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

    public function show($id)
    {
        try {
            $rule = PayRoutingRule::with(['channel'])->findOrFail($id);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $rule]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
