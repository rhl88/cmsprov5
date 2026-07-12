<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\CrawlTask;
use App\Apps\CmsproAistock\Services\CrawlService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 采集任务日志控制器
 */
class CrawlTaskController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.crawl_tasks.index');
    }

    public function list(Request $request)
    {
        $query = CrawlTask::query();

        if ($platformId = $request->input('platform_id')) {
            $query->where('platform_id', $platformId);
        }
        if ($platformName = $request->input('platform_name')) {
            $query->where('platform_name', $platformName);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($keyword = $request->input('keyword')) {
            $query->where('keyword', 'like', "%{$keyword}%");
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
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
     * 查看采集任务详情
     */
    public function show($id)
    {
        $task = CrawlTask::find($id);
        if (!$task) {
            return response()->json(['code' => 404, 'message' => '任务不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $task]);
    }

    /**
     * 手动触发采集
     */
    public function trigger(Request $request)
    {
        try {
            $crawlService = app(CrawlService::class);
            $stats = $crawlService->crawl();

            return response()->json([
                'code' => 0,
                'message' => sprintf('采集完成，共采集 %d 条数据', $stats['data_count']),
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '采集失败：' . $e->getMessage()], 400);
        }
    }

    /**
     * 重试失败的采集任务
     */
    public function retry($id)
    {
        try {
            $task = CrawlTask::find($id);
            if (!$task) {
                return response()->json(['code' => 404, 'message' => '任务不存在'], 404);
            }
            if ($task->status != 3 && $task->status != 0) {
                return response()->json(['code' => 400, 'message' => '仅支持重试失败或待执行的任务']);
            }

            $crawlService = app(CrawlService::class);
            $result = $crawlService->retryTask((int)$id);

            return response()->json([
                'code' => 0,
                'message' => sprintf('重试成功，采集到 %d 条数据（HTTP %d）', $result['data_count'], $result['response_code']),
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 500, 'message' => '重试失败：' . $e->getMessage()], 500);
        }
    }
}
