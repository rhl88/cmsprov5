<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowFeedback;
use App\Apps\CmsproFlow\Models\FlowLog;
use App\Apps\CmsproFlow\Models\FlowTemplate;
use App\Apps\CmsproFlow\Services\ExecutionEngine;
use App\Apps\CmsproFlow\Services\WebSocketServer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端工作流：流程执行
 *
 * 支持在线执行（服务端调用节点处理器）与桌面端下发（通过 WebSocket）两种模式。
 * 应用调用节点的辅助 API 用于在设计器中配置目标应用与接口。
 */
class ExecuteController extends Controller
{
    public function __construct(
        protected ExecutionEngine $engine,
        protected WebSocketServer $wsServer
    ) {}

    /**
     * 执行主页面
     */
    public function index(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        return view('cmspro.flow::user.execute.index', [
            'flow' => $flow,
        ]);
    }

    /**
     * 在线执行流程
     */
    public function executeOnline(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        if ($flow->status !== Flow::STATUS_ENABLED) {
            return response()->json(['code' => 1, 'message' => '流程未启用，无法执行']);
        }

        $log = $this->engine->executeFlow($flowId, Flow::RUN_MODE_ONLINE, $userId);

        return response()->json([
            'code' => 0,
            'message' => $log->status === FlowLog::STATUS_SUCCESS ? '执行成功' : '执行失败',
            'data' => [
                'log_id' => $log->id,
                'status' => $log->status,
                'duration' => $log->duration,
                'output' => $log->output,
                'error' => $log->error,
            ],
        ]);
    }

    /**
     * 桌面端下发执行
     *
     * 通过 WebSocket 服务将流程下发至桌面客户端执行。
     * 实际下发逻辑在阶段 6 完善（需 Web 端作为 WS 客户端连接到 WS 服务）。
     */
    public function executeDesktop(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        if ($flow->status !== Flow::STATUS_ENABLED) {
            return response()->json(['code' => 1, 'message' => '流程未启用，无法执行']);
        }

        if (!class_exists(\Workerman\Worker::class)) {
            return response()->json(['code' => 1, 'message' => 'WebSocket 服务未就绪（缺少 Workerman 依赖）']);
        }
        if (!$this->wsServer->isRunning()) {
            return response()->json(['code' => 1, 'message' => 'WebSocket 服务未启动，请先在后台启动']);
        }

        // 创建下发日志（执行结果由桌面客户端回报后更新）
        // 实际 WS 下发逻辑在阶段 6 实现：Web 端作为 WS 客户端发送 start 消息
        $log = FlowLog::create([
            'flow_id' => $flowId,
            'user_id' => $userId,
            'run_mode' => $flow->run_mode,
            'status' => FlowLog::STATUS_RUNNING,
            'start_at' => now(),
            'output' => '流程下发请求已记录，等待桌面客户端连接后执行',
        ]);

        return response()->json([
            'code' => 0,
            'message' => '流程下发请求已记录，桌面客户端连接后将自动执行',
            'data' => ['log_id' => $log->id],
        ]);
    }

    /**
     * 获取流程执行日志列表
     */
    public function logs(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $query = FlowLog::where('flow_id', $flowId)->where('user_id', $userId);
        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'list' => $list,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ]);
    }

    /**
     * 应用调用节点辅助 API：获取已启用应用列表
     *
     * 用于设计器中 app_call 节点选择目标应用，排除自身避免循环调用。
     */
    public function apps(Request $request)
    {
        $result = app(\App\Services\AppManagerService::class)->getInstalledApps();
        $apps = $result['data'] ?? [];

        // 过滤启用的应用（status=1），排除 cmspro.flow 自身避免循环调用
        $apps = array_values(array_filter($apps, function ($app) {
            $status = $app['status'];
            if (is_object($status)) { $status = $status->value ?? 1; }
            return (int) $status === 1 && ($app['app_id'] ?? '') !== 'cmspro.flow';
        }));

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $apps,
        ]);
    }

    /**
     * 应用调用节点辅助 API：获取指定应用的 API 端点列表
     *
     * 通过扫描目标应用的路由文件获取 API 端点。
     * AppScannerService 在阶段 6 实现，不存在时返回空列表。
     */
    public function apis(Request $request)
    {
        $appId = $request->input('app_id');
        if (empty($appId)) {
            return response()->json(['code' => 1, 'message' => '参数 app_id 必填']);
        }

        $scannerClass = \App\Apps\CmsproFlow\Services\AppScannerService::class;
        if (!class_exists($scannerClass)) {
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [],
            ]);
        }

        $apis = app($scannerClass)->scanAppApis($appId);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $apis,
        ]);
    }

    /**
     * CmsproTaskmgr 集成：为流程创建定时调度任务
     *
     * 通过 TaskService 创建 Artisan 类型任务，command 为 flow:run {flowId}。
     * 创建后由 Laravel Scheduler 按 Cron 表达式自动调度执行。
     */
    public function createSchedule(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'cron_expression' => 'required|string|max:50',
            'description' => 'nullable|string|max:500',
        ]);

        $taskServiceClass = \App\Apps\CmsproTaskmgr\Services\TaskService::class;
        if (!class_exists($taskServiceClass)) {
            return response()->json(['code' => 1, 'message' => '任务管理应用未安装或未启用']);
        }

        $taskService = app($taskServiceClass);

        // 校验 Cron 表达式
        if (method_exists($taskService, 'validateCronExpression')) {
            if (!$taskService->validateCronExpression($data['cron_expression'])) {
                return response()->json(['code' => 1, 'message' => 'Cron 表达式格式无效']);
            }
        }

        try {
            $task = $taskService->createTask([
                'name' => $data['name'],
                'type' => 1,  // Artisan 命令
                'command' => "flow:run {$flowId}",
                'cron_expression' => $data['cron_expression'],
                'status' => 1,
                'without_overlapping' => 1,
                'timeout' => 600,
                'description' => $data['description'] ?? "工作流「{$flow->name}」定时调度",
            ]);

            return response()->json([
                'code' => 0,
                'message' => '调度任务创建成功',
                'data' => [
                    'task_id' => $task->id ?? 0,
                    'task_name' => $task->name ?? '',
                    'command' => "flow:run {$flowId}",
                    'cron_expression' => $data['cron_expression'],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 1,
                'message' => '创建调度任务失败：' . $e->getMessage(),
            ]);
        }
    }

    /**
     * 提交/更新流程反馈评分
     *
     * 用户对生成的流程评价「好用/不好用」，反哺该流程来源模板的排序。
     *
     * POST /user/api/cmspro/flow/execute/feedback/{flowId}
     * Body: { rating: 1|-1, comment: "可选说明" }
     */
    public function feedback(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $data = $request->validate([
            'rating' => 'required|integer|in:1,-1',
            'comment' => 'nullable|string|max:500',
        ]);

        // 幂等：同一用户对同一流程只保留一条反馈（可切换评分）
        $feedback = FlowFeedback::updateOrCreate(
            ['flow_id' => $flowId, 'user_id' => $userId],
            [
                'template_id' => (int) ($flow->template_id ?? 0),
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]
        );

        // 反哺模板排序（仅当流程来源于模板时）
        if (!empty($flow->template_id)) {
            $this->refreshTemplateSort((int) $flow->template_id);
        }

        return response()->json([
            'code' => 0,
            'message' => '感谢反馈',
            'data' => [
                'rating' => $feedback->rating,
            ],
        ]);
    }

    /**
     * 获取当前用户对该流程的反馈
     *
     * GET /user/api/cmspro/flow/execute/feedback/{flowId}
     */
    public function getFeedback(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $feedback = FlowFeedback::where('flow_id', $flowId)
            ->where('user_id', $userId)
            ->first();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'rating' => $feedback ? $feedback->rating : 0,
                'comment' => $feedback ? $feedback->comment : '',
            ],
        ]);
    }

    /**
     * 根据模板累计好评净分刷新模板排序
     *
     * 净分 = 好用数 - 不好用数；净分越高排序值越小（越靠前）。
     * sort 计算：base(50) - 净分，并夹取到 [0, 999] 区间，避免越界。
     */
    protected function refreshTemplateSort(int $templateId): void
    {
        $template = FlowTemplate::find($templateId);
        if ($template === null) {
            return;
        }

        $good = FlowFeedback::where('template_id', $templateId)
            ->where('rating', FlowFeedback::RATING_GOOD)->count();
        $bad = FlowFeedback::where('template_id', $templateId)
            ->where('rating', FlowFeedback::RATING_BAD)->count();

        $net = $good - $bad;
        $sort = max(0, min(999, 50 - $net));

        $template->update(['sort' => $sort]);
    }
}
