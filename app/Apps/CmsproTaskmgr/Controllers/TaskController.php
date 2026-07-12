<?php

namespace App\Apps\CmsproTaskmgr\Controllers;

use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use App\Apps\CmsproTaskmgr\Models\Task;
use App\Apps\CmsproTaskmgr\Models\TaskLog;
use App\Apps\CmsproTaskmgr\Services\TaskService;
use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TaskController extends Controller
{
    protected TaskService $taskService;

    protected LocalServiceClient $localServiceClient;

    public function __construct(TaskService $taskService, LocalServiceClient $localServiceClient)
    {
        $this->taskService = $taskService;
        $this->localServiceClient = $localServiceClient;
    }

    /**
     * 任务列表页面
     */
    public function index()
    {
        return view('cmspro.taskmgr::index');
    }

    /**
     * 任务表单页面（新增/编辑）
     */
    public function form(Request $request)
    {
        return view('cmspro.taskmgr::form');
    }

    /**
     * 执行日志页面
     */
    public function logs()
    {
        return view('cmspro.taskmgr::logs');
    }

    /**
     * 获取任务列表 API
     */
    public function apiList(Request $request)
    {
        $result = $this->taskService->getTaskList($request->all());

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * 获取单个任务详情 API
     */
    public function apiDetail(Request $request, $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['code' => 1, 'message' => '任务不存在']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $task,
        ]);
    }

    /**
     * 创建任务 API
     */
    public function apiStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|integer|in:1,2,3',
            'command' => 'required|string|max:500',
            'cron_expression' => 'required|string|max:100',
            'status' => 'nullable|integer|in:0,1',
            'without_overlapping' => 'nullable|integer|in:0,1',
            'timeout' => 'nullable|integer|min:1|max:3600',
            'description' => 'nullable|string|max:500',
        ]);

        // 验证 Cron 表达式
        if (!$this->taskService->validateCronExpression($data['cron_expression'])) {
            return response()->json(['code' => 1, 'message' => 'Cron表达式格式无效']);
        }

        // Artisan 类型任务校验命令是否存在
        if ((int) $data['type'] === Task::TYPE_ARTISAN && !$this->taskService->artisanCommandExists($data['command'])) {
            return response()->json(['code' => 1, 'message' => 'Artisan命令不存在：' . $data['command']]);
        }

        $data['status'] = $data['status'] ?? 1;
        $data['without_overlapping'] = $data['without_overlapping'] ?? 0;
        $data['timeout'] = $data['timeout'] ?? 600;

        $task = $this->taskService->createTask($data);

        return response()->json([
            'code' => 0,
            'message' => '创建成功',
            'data' => $task,
        ]);
    }

    /**
     * 更新任务 API
     */
    public function apiUpdate(Request $request, $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['code' => 1, 'message' => '任务不存在']);
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|integer|in:1,2,3',
            'command' => 'required|string|max:500',
            'cron_expression' => 'required|string|max:100',
            'status' => 'nullable|integer|in:0,1',
            'without_overlapping' => 'nullable|integer|in:0,1',
            'timeout' => 'nullable|integer|min:1|max:3600',
            'description' => 'nullable|string|max:500',
        ]);

        // 验证 Cron 表达式
        if (!$this->taskService->validateCronExpression($data['cron_expression'])) {
            return response()->json(['code' => 1, 'message' => 'Cron表达式格式无效']);
        }

        // Artisan 类型任务校验命令是否存在
        if ((int) $data['type'] === Task::TYPE_ARTISAN && !$this->taskService->artisanCommandExists($data['command'])) {
            return response()->json(['code' => 1, 'message' => 'Artisan命令不存在：' . $data['command']]);
        }

        $task = $this->taskService->updateTask($task, $data);

        return response()->json([
            'code' => 0,
            'message' => '更新成功',
            'data' => $task,
        ]);
    }

    /**
     * 删除任务 API
     */
    public function apiDelete(Request $request, $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['code' => 1, 'message' => '任务不存在']);
        }

        $this->taskService->deleteTask($task);

        return response()->json([
            'code' => 0,
            'message' => '删除成功',
        ]);
    }

    /**
     * 切换任务状态 API
     */
    public function apiToggleStatus(Request $request, $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['code' => 1, 'message' => '任务不存在']);
        }

        $task = $this->taskService->toggleStatus($task);

        return response()->json([
            'code' => 0,
            'message' => $task->status === Task::STATUS_ENABLED ? '已启用' : '已禁用',
            'data' => $task,
        ]);
    }

    /**
     * 手动执行任务 API
     */
    public function apiExecute(Request $request, $id)
    {
        $task = Task::find($id);

        if (!$task) {
            return response()->json(['code' => 1, 'message' => '任务不存在']);
        }

        $log = $this->taskService->executeTask($task);

        $success = $log->status === TaskLog::STATUS_SUCCESS;
        $message = $success ? '执行成功' : ($log->error ?: '执行失败');

        return response()->json([
            'code' => $success ? 0 : 1,
            'message' => $message,
            'data' => $log,
        ]);
    }

    /**
     * 批量执行任务 API
     */
    public function apiBatchExecute(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids) || !is_array($ids)) {
            return response()->json(['code' => 1, 'message' => '请选择要执行的任务']);
        }

        $results = [];
        $successCount = 0;
        $failCount = 0;

        foreach ($ids as $id) {
            $task = Task::find((int) $id);
            if (!$task) {
                $results[] = ['id' => $id, 'status' => 0, 'message' => '任务不存在'];
                $failCount++;
                continue;
            }

            $log = $this->taskService->executeTask($task);
            $isOk = $log->status === TaskLog::STATUS_SUCCESS;
            $results[] = [
                'id' => $id,
                'name' => $task->name,
                'status' => $log->status,
                'message' => $isOk ? '成功' : ($log->error ? Str::limit($log->error, 100) : '失败'),
            ];
            $isOk ? $successCount++ : $failCount++;
        }

        return response()->json([
            'code' => $failCount > 0 ? 1 : 0,
            'message' => "执行完成：成功 {$successCount} 个，失败 {$failCount} 个",
            'data' => ['results' => $results, 'success' => $successCount, 'fail' => $failCount],
        ]);
    }

    /**
     * 获取执行日志列表 API
     */
    public function apiLogList(Request $request)
    {
        $result = $this->taskService->getLogList($request->all());

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * 获取日志详情 API
     */
    public function apiLogDetail(Request $request, $id)
    {
        $log = TaskLog::with('task:id,name,type')->find($id);

        if (!$log) {
            return response()->json(['code' => 1, 'message' => '日志不存在']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $log,
        ]);
    }

    /**
     * 删除日志 API
     */
    public function apiLogDelete(Request $request, $id)
    {
        $log = TaskLog::find($id);

        if (!$log) {
            return response()->json(['code' => 1, 'message' => '日志不存在']);
        }

        $log->delete();

        return response()->json([
            'code' => 0,
            'message' => '删除成功',
        ]);
    }

    /**
     * 清空指定任务的日志 API
     */
    public function apiLogClear(Request $request, $taskId)
    {
        TaskLog::where('task_id', $taskId)->delete();

        return response()->json([
            'code' => 0,
            'message' => '日志已清空',
        ]);
    }

    /**
     * 获取可用的 Artisan 命令列表 API
     */
    public function apiArtisanCommands()
    {
        $commands = $this->taskService->getArtisanCommands();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $commands,
        ]);
    }

    /**
     * 检查本地服务状态 API
     * GET /api/local-service/check
     */
    public function apiCheckLocalService()
    {
        $driver = ConfigItem::where('code', 'app_cmspro_taskmgr_execution_driver')->value('value')
            ?? config('apps.cmspro.taskmgr.execution_driver', 'local');

        $binary = base_path('app/Apps/CmsproLocalservice/Bin/windows/cmspro-local-service.exe');
        if (PHP_OS_FAMILY !== 'Windows') {
            $binary = base_path('app/Apps/CmsproLocalservice/Bin/linux/cmspro-local-service');
        }
        $binaryExists = file_exists($binary);

        // 尝试探测服务是否在线
        $online = false;
        $version = null;
        try {
            $status = $this->localServiceClient->status();
            $online = ($status['code'] ?? -1) === 0;
            if ($online) {
                $version = $status['data']['version'] ?? null;
            }
        } catch (\Throwable $e) {
            // 服务未运行
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'online' => $online,
                'version' => $version,
                'binary_exists' => $binaryExists,
                'execution_driver' => $driver,
            ],
        ]);
    }

    /**
     * 切换执行驱动 API
     * POST /api/local-service/driver
     */
    public function apiSwitchDriver(Request $request)
    {
        $driver = $request->input('driver');
        if (!in_array($driver, [TaskService::DRIVER_LOCAL, TaskService::DRIVER_GO_SERVICE], true)) {
            return response()->json(['code' => 1, 'message' => '无效的执行驱动']);
        }

        // 查找或创建 config_items 中的配置项
        $configCode = 'app_cmspro_taskmgr_execution_driver';
        $item = \App\Models\ConfigItem::where('code', $configCode)->first();

        if ($item) {
            $item->update(['value' => $driver]);
        } else {
            // 查找应用配置组
            $group = \App\Models\ConfigGroup::where('app_id', 'cmspro.taskmgr')->first();
            \App\Models\ConfigItem::create([
                'code' => $configCode,
                'name' => '执行驱动',
                'value' => $driver,
                'type' => 'select',
                'group_id' => $group?->id,
                'status' => 1,
            ]);
        }

        return response()->json(['code' => 0, 'message' => '切换成功', 'data' => ['driver' => $driver]]);
    }
}
