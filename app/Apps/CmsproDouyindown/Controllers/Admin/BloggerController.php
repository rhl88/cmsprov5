<?php

namespace App\Apps\CmsproDouyindown\Controllers\Admin;

use App\Apps\CmsproDouyindown\Models\Blogger;
use App\Apps\CmsproDouyindown\Services\DouyinCrawlService;
use App\Apps\CmsproTaskmgr\Models\Task;
use App\Apps\CmsproTaskmgr\Models\TaskLog;
use App\Apps\CmsproTaskmgr\Services\TaskService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 博主管理控制器
 */
class BloggerController extends Controller
{
    /**
     * 博主管理页面
     */
    public function index()
    {
        return view('cmspro.douyindown::Admin.bloggers.index');
    }

    /**
     * 博主列表API
     */
    public function list(Request $request)
    {
        $query = Blogger::query();

        if ($platform = $request->input('platform')) {
            $query->where('platform', $platform);
        }
        if ($nickname = $request->input('nickname')) {
            $query->where('nickname', 'like', "%{$nickname}%");
        }
        if (strlen($request->input('status', '')) > 0) {
            $query->where('status', (int) $request->input('status'));
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->withCount(['videos as video_count'])
            ->orderBy('id', 'desc')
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
     * 添加博主
     */
    public function store(Request $request)
    {
        $request->validate([
            'douyin_id' => 'required|string|max:500',
            'platform' => 'nullable|string|max:20',
        ]);

        $douyinId = $request->input('douyin_id');
        $platform = $request->input('platform', 'douyin');

        // 解析 sec_uid
        $crawlService = app(DouyinCrawlService::class);
        $parsed = $crawlService->parseDouyinId($douyinId);

        if (!$parsed) {
            return response()->json(['code' => 400, 'message' => '无法解析抖音号或URL，请检查输入'], 400);
        }

        // 去重检查（按 sec_uid 和 douyin_id）
        $exists = Blogger::where('sec_uid', $parsed['sec_uid'])
            ->orWhere('douyin_id', $douyinId)
            ->exists();
        if ($exists) {
            return response()->json(['code' => 400, 'message' => '该博主已添加'], 400);
        }

        $blogger = Blogger::create([
            'platform' => $platform,
            'douyin_id' => $douyinId,
            'sec_uid' => $parsed['sec_uid'],
            'blogger_url' => $parsed['blogger_url'],
            'status' => 1,
        ]);

        return response()->json(['code' => 0, 'message' => '添加成功', 'data' => $blogger]);
    }

    /**
     * 博主详情
     */
    public function show($id)
    {
        $blogger = Blogger::with('videos')->find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $blogger]);
    }

    /**
     * 编辑博主
     */
    public function update(Request $request, $id)
    {
        $blogger = Blogger::find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }

        $data = $request->only(['nickname', 'status']);
        $updateData = array_filter($data, function ($value) {
            return $value !== null && $value !== '';
        });

        $blogger->update($updateData);

        return response()->json(['code' => 0, 'message' => '更新成功', 'data' => $blogger]);
    }

    /**
     * 删除博主
     */
    public function destroy($id)
    {
        $blogger = Blogger::find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }

        // 级联删除关联视频（事务保证一致性）
        DB::transaction(function () use ($blogger) {
            $blogger->videos()->delete();
            $blogger->delete();
        });

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 触发抓取（同步执行）
     */
    public function crawl($id)
    {
        $blogger = Blogger::find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }

        if ($blogger->status != 1) {
            return response()->json(['code' => 400, 'message' => '博主已禁用，请先启用'], 400);
        }

        // 检查抓取间隔
        $remainMinutes = $this->getCrawlIntervalRemaining($blogger);
        if ($remainMinutes > 0) {
            return response()->json([
                'code' => 400,
                'message' => sprintf('抓取间隔不足，请 %d 分钟后再试', $remainMinutes),
            ], 400);
        }

        // 步骤1：确保 Taskmgr 任务列表中存在"抖音博主抓取"
        $task = $this->ensureCrawlTask();

        // 步骤2：创建执行日志
        $taskLog = TaskLog::create([
            'task_id' => $task->id,
            'status' => TaskLog::STATUS_PROCESSING,
            'output' => '正在抓取中...',
            'error' => '',
            'start_at' => now(),
            'end_at' => null,
            'duration' => 0,
        ]);

        // 步骤4：更新博主最后抓取时间
        $blogger->update(['last_crawled_at' => now()->format('Y-m-d H:i:s')]);

        // 步骤5：同步执行抓取
        try {
            $crawlService = app(DouyinCrawlService::class);
            $stats = $crawlService->crawlBlogger($blogger);

            $output = sprintf(
                '抓取完成：发现视频 %d 个，新增视频 %d 个，博主信息更新：%s',
                $stats['videos_found'],
                $stats['videos_new'],
                $stats['blogger_updated'] ? '是' : '否'
            );

            $taskLog->update([
                'status' => TaskLog::STATUS_SUCCESS,
                'output' => $output,
                'end_at' => now(),
                'duration' => time() - strtotime($taskLog->start_at),
            ]);

            return response()->json([
                'code' => 0,
                'message' => $output,
            ]);
        } catch (\Throwable $e) {
            $errorMsg = '抓取失败：' . $e->getMessage();
            Log::error($errorMsg, ['blogger_id' => $blogger->id, 'trace' => $e->getTraceAsString()]);

            $taskLog->update([
                'status' => TaskLog::STATUS_FAILED,
                'error' => $errorMsg,
                'output' => '',
                'end_at' => now(),
                'duration' => time() - strtotime($taskLog->start_at),
            ]);

            return response()->json([
                'code' => 50001,
                'message' => $errorMsg,
            ], 500);
        }
    }

    /**
     * 确保 Taskmgr 中存在"抖音博主抓取"持久任务
     */
    protected function ensureCrawlTask(): Task
    {
        $task = Task::where('name', '抖音博主抓取')
            ->where('type', Task::TYPE_ARTISAN)
            ->first();

        if (!$task) {
            $taskService = app(TaskService::class);
            $task = $taskService->createTask([
                'name' => '抖音博主抓取',
                'type' => Task::TYPE_ARTISAN,
                'command' => 'cmspro:douyindown-crawl',
                'cron_expression' => '0 0 1 1 *',
                'status' => Task::STATUS_ENABLED,
                'without_overlapping' => 1,
                'timeout' => 300,
                'description' => '由 【抖音下载】应用自动创建，用于抓取抖音博主视频',
            ]);
        }

        return $task;
    }

    /**
     * 检查抓取间隔，返回剩余等待分钟数（0 表示可抓取）
     */
    protected function getCrawlIntervalRemaining(Blogger $blogger): int
    {
        if (!$blogger->last_crawled_at) {
            return 0;
        }

        $intervalMinutes = (int) $this->getConfigValue('crawl_interval', 30);
        $elapsedMinutes = (time() - strtotime($blogger->last_crawled_at)) / 60;

        return $elapsedMinutes < $intervalMinutes
            ? (int) ceil($intervalMinutes - $elapsedMinutes)
            : 0;
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, $default = '')
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_douyindown_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
