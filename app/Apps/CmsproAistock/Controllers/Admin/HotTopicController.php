<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Apps\CmsproAistock\Services\HotTopicService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 热点排名管理控制器
 */
class HotTopicController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.hot_topics.index');
    }

    public function list(Request $request)
    {
        $query = HotTopic::query();

        if ($date = $request->input('analysis_date')) {
            $query->where('analysis_date', $date);
        } else {
            $query->where('analysis_date', now()->format('Y-m-d'));
        }
        if ($concept = $request->input('concept')) {
            $query->where('concept', 'like', "%{$concept}%");
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('rank', 'asc')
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

    /**
     * 手动触发热点分析
     */
    public function analyze(Request $request)
    {
        try {
            $service = app(HotTopicService::class);
            $stats = $service->analyze();

            return response()->json([
                'code' => 0,
                'message' => sprintf('分析完成，生成 %d 个热点', $stats['topics']),
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '分析失败：' . $e->getMessage()], 400);
        }
    }

    /**
     * 更新热点状态
     */
    public function updateStatus(Request $request, $id)
    {
        $topic = HotTopic::find($id);
        if (!$topic) {
            return response()->json(['code' => 404, 'message' => '热点不存在'], 404);
        }

        $status = (int) $request->input('status', 1);
        $topic->update(['status' => $status]);

        return response()->json(['code' => 0, 'message' => '更新成功']);
    }
}
