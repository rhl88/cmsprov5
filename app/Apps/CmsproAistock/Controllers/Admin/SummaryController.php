<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\DailySummary;
use App\Apps\CmsproAistock\Services\SummaryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 午盘总结管理控制器
 */
class SummaryController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.summaries.index');
    }

    public function edit(Request $request)
    {
        $id = $request->input('id');
        $summary = $id ? DailySummary::find($id) : null;
        return view('aistock::Admin.summaries.edit', compact('summary'));
    }

    public function list(Request $request)
    {
        $query = DailySummary::query();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($date = $request->input('summary_date')) {
            $query->where('summary_date', $date);
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('summary_date', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'count' => $total,
            'data' => $list,
        ]);
    }

    public function show($id)
    {
        $summary = DailySummary::find($id);
        if (!$summary) {
            return response()->json(['code' => 404, 'message' => '总结不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $summary]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'summary_date' => 'required|date',
            'market_direction' => 'nullable|string|max:50',
            'ai_analysis' => 'nullable|string',
            'human_comment' => 'nullable|string',
            'hot_concepts' => 'nullable|string|max:500',
            'risk_warning' => 'nullable|string',
        ]);

        try {
            $summary = DailySummary::create([
                'summary_date' => $request->input('summary_date'),
                'market_direction' => $request->input('market_direction', ''),
                'ai_analysis' => $request->input('ai_analysis'),
                'human_comment' => $request->input('human_comment'),
                'hot_concepts' => $request->input('hot_concepts', ''),
                'risk_warning' => $request->input('risk_warning'),
                'status' => (int) $request->input('status', 0),
                'author_id' => $request->user()->id ?? 0,
            ]);

            return response()->json(['code' => 0, 'message' => '创建成功', 'data' => $summary]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $summary = DailySummary::find($id);
        if (!$summary) {
            return response()->json(['code' => 404, 'message' => '总结不存在'], 404);
        }

        $summary->update([
            'market_direction' => $request->input('market_direction', $summary->market_direction),
            'ai_analysis' => $request->input('ai_analysis', $summary->ai_analysis),
            'human_comment' => $request->input('human_comment', $summary->human_comment),
            'hot_concepts' => $request->input('hot_concepts', $summary->hot_concepts),
            'risk_warning' => $request->input('risk_warning', $summary->risk_warning),
        ]);

        return response()->json(['code' => 0, 'message' => '更新成功', 'data' => $summary]);
    }

    /**
     * 发布午盘总结
     */
    public function publish($id)
    {
        try {
            $service = app(SummaryService::class);
            $authorId = request()->user()->id ?? 0;
            $result = $service->publish((int) $id, $authorId);

            if ($result) {
                return response()->json(['code' => 0, 'message' => '发布成功']);
            }
            return response()->json(['code' => 404, 'message' => '总结不存在'], 404);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 手动生成午盘总结
     */
    public function generate()
    {
        try {
            $service = app(SummaryService::class);
            $result = $service->generateSummary();

            if ($result) {
                return response()->json([
                    'code' => 0,
                    'message' => '生成成功',
                    'data' => $result,
                ]);
            }

            // 检查是否已存在
            $today = now()->format('Y-m-d');
            $exists = DailySummary::where('summary_date', $today)->exists();
            if ($exists) {
                return response()->json(['code' => 400, 'message' => '今日总结已存在，如需重新生成请先删除'], 400);
            }

            return response()->json(['code' => 400, 'message' => '生成失败，可能无当日数据或AI分析失败'], 400);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '生成失败：' . $e->getMessage()], 400);
        }
    }
}
