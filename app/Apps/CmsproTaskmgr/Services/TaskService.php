<?php

namespace App\Apps\CmsproTaskmgr\Services;

use App\Apps\CmsproLocalservice\Services\LocalServiceClient;
use App\Apps\CmsproTaskmgr\Models\Task;
use App\Apps\CmsproTaskmgr\Models\TaskLog;
use App\Models\ConfigItem;
use Cron\CronExpression;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class TaskService
{
    /**
     * 驱动类型：本地执行
     */
    public const DRIVER_LOCAL = 'local';

    /**
     * 驱动类型：Go 本地服务执行
     */
    public const DRIVER_GO_SERVICE = 'go_service';

    protected LocalServiceClient $localServiceClient;

    /**
     * 当前执行驱动（从配置读取）
     */
    protected string $driver;

    /**
     * 当前配置的 app_id（从配置读取）
     */
    protected string $appId;

    public function __construct(LocalServiceClient $localServiceClient)
    {
        $this->localServiceClient = $localServiceClient;
        $this->driver = ConfigItem::where('code', 'app_cmspro_taskmgr_execution_driver')->value('value')
            ?? config('apps.cmspro.taskmgr.execution_driver', self::DRIVER_LOCAL);
        $this->appId = config('apps.cmspro.taskmgr.app_id', 'cmspro.taskmgr');
    }

    /**
     * 执行任务
     */
    public function executeTask(Task $task): TaskLog
    {
        $startTime = microtime(true);
        $startAt = now();
        $output = '';
        $error = '';
        $status = TaskLog::STATUS_SUCCESS;

        try {
            // Artisan 类型任务：预先检查命令是否存在，给出明确的中文错误提示
            if ($task->type === Task::TYPE_ARTISAN) {
                $command = trim($task->command);
                $commandName = explode(' ', $command)[0];
                $allCommands = Artisan::all();

                if (!array_key_exists($command, $allCommands)) {
                    $namespace = str_contains($commandName, ':') ? explode(':', $commandName)[0] : $commandName;
                    $namespaceCommands = array_filter(array_keys($allCommands), fn($n) => str_starts_with($n, $namespace . ':'));

                    if (empty($namespaceCommands) && !array_key_exists($namespace, $allCommands)) {
                        $error = sprintf(
                            'Artisan 命令 "%s" 不存在。可能原因：该命令所属的应用未启用或未安装，请前往「应用管理」检查并启用相关应用后重试。',
                            $command
                        );
                    } else {
                        $error = sprintf(
                            'Artisan 命令 "%s" 不存在，可用的 %s 命名空间命令有：%s',
                            $command,
                            $namespace,
                            implode('、', $namespaceCommands)
                        );
                    }
                    $status = TaskLog::STATUS_FAILED;
                    goto saveLog;
                }
            }

            if ($this->driver === self::DRIVER_GO_SERVICE) {
                $this->executeViaGoService($task, $output, $error);
            } else {
                match ($task->type) {
                    Task::TYPE_ARTISAN => $this->executeArtisan($task, $output, $error),
                    Task::TYPE_SHELL => $this->executeShell($task, $output, $error),
                    Task::TYPE_URL => $this->executeUrl($task, $output, $error),
                    default => throw new \RuntimeException("未知的任务类型：{$task->type}"),
                };
            }

            if (!empty($error)) {
                $status = TaskLog::STATUS_FAILED;
            }
        } catch (\Throwable $e) {
            $status = TaskLog::STATUS_FAILED;
            $error = $e->getMessage();
            Log::error('定时任务执行异常', [
                'task_id' => $task->id,
                'task_name' => $task->name,
                'driver' => $this->driver,
                'error' => $e->getMessage(),
            ]);
        }

        saveLog:
        $endTime = microtime(true);
        $duration = (int) (($endTime - $startTime) * 1000);

        // 更新任务执行时间
        $task->last_run_at = $startAt;
        $task->next_run_at = $this->calculateNextRunAt($task->cron_expression);
        $task->save();

        // 记录执行日志
        return TaskLog::create([
            'task_id' => $task->id,
            'status' => $status,
            'output' => Str::limit($output, 60000),
            'error' => Str::limit($error, 60000),
            'start_at' => $startAt,
            'end_at' => now(),
            'duration' => $duration,
        ]);
    }

    /**
     * 通过 Go 本地服务执行任务
     */
    protected function executeViaGoService(Task $task, string &$output, string &$error): void
    {
        $type = match ($task->type) {
            Task::TYPE_ARTISAN => 'system.exec',
            Task::TYPE_SHELL => 'system.exec',
            Task::TYPE_URL => 'system.exec',
            default => throw new \RuntimeException("未知的任务类型：{$task->type}"),
        };

        $params = $this->buildGoServiceParams($task);
        $timeout = $task->timeout > 0 ? $task->timeout + 5 : null;

        $result = $this->localServiceClient->exec($this->appId, $type, $params, $timeout);

        if (($result['code'] ?? -1) !== 0) {
            $error = $result['message'] ?? '本地服务任务执行失败';
            return;
        }

        $data = $result['data'] ?? [];
        $output = $data['stdout'] ?? '';

        if (isset($data['exit_code']) && $data['exit_code'] !== 0) {
            $error = "进程退出码：{$data['exit_code']}";
        }
    }

    /**
     * 构建 Go 服务请求参数
     */
    protected function buildGoServiceParams(Task $task): array
    {
        return match ($task->type) {
            Task::TYPE_ARTISAN => [
                'command' => sprintf('php %s/artisan %s', base_path(), $task->command),
                'timeout' => $task->timeout,
            ],
            Task::TYPE_SHELL => [
                'command' => $task->command,
                'timeout' => $task->timeout,
            ],
            Task::TYPE_URL => [
                'command' => $this->buildCurlCommand($task->command, $task->timeout),
                'timeout' => $task->timeout + 5,
            ],
            default => throw new \RuntimeException("未知的任务类型：{$task->type}"),
        };
    }

    /**
     * 构建 curl 命令替代 PHP Http 请求
     */
    protected function buildCurlCommand(string $url, int $timeout): string
    {
        $escapedUrl = escapeshellarg($url);
        return sprintf('curl -s -o - -w "\n%%{http_code}" --max-time %d %s', $timeout, $escapedUrl);
    }

    /**
     * 执行 Artisan 命令
     */
    protected function executeArtisan(Task $task, string &$output, string &$error): void
    {
        try {
            Artisan::call($task->command, []);
            $output = Artisan::output();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    }

    /**
     * 执行 Shell 命令
     */
    protected function executeShell(Task $task, string &$output, string &$error): void
    {
        $process = Process::fromShellCommandline($task->command);
        $process->setTimeout($task->timeout);
        $process->run();

        $output = $process->getOutput();

        if (!$process->isSuccessful()) {
            $error = $process->getErrorOutput() ?: "进程退出码：{$process->getExitCode()}";
        }
    }

    /**
     * 执行 URL 请求
     */
    protected function executeUrl(Task $task, string &$output, string &$error): void
    {
        try {
            $response = Http::timeout($task->timeout)->get($task->command);

            $output = "HTTP {$response->status()}\n" . Str::limit($response->body(), 50000);

            if (!$response->successful()) {
                $error = "HTTP请求失败，状态码：{$response->status()}";
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
    }

    /**
     * 计算 Cron 表达式的下次执行时间
     */
    public function calculateNextRunAt(string $cronExpression): ?string
    {
        try {
            $cron = new CronExpression($cronExpression);

            return $cron->getNextRunDate()->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * 验证 Cron 表达式是否有效
     */
    public function validateCronExpression(string $expression): bool
    {
        try {
            new CronExpression($expression);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 验证 Artisan 命令是否存在
     */
    public function artisanCommandExists(string $command): bool
    {
        try {
            return array_key_exists($command, Artisan::all());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 获取可用的 Artisan 命令列表
     */
    public function getArtisanCommands(): array
    {
        try {
            $commands = Artisan::all();
            $list = [];

            foreach ($commands as $name => $command) {
                $list[] = [
                    'name' => $name,
                    'description' => $command->getDescription() ?: '',
                ];
            }

            return $list;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * 获取任务列表（分页）
     */
    public function getTaskList(array $params = []): array
    {
        $query = Task::query();

        if (!empty($params['name'])) {
            $query->where('name', 'like', "%{$params['name']}%");
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', (int) $params['status']);
        }

        if (!empty($params['type'])) {
            $query->where('type', (int) $params['type']);
        }

        $page = (int) ($params['page'] ?? 1);
        $pageSize = (int) ($params['page_size'] ?? 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 获取日志列表（分页）
     */
    public function getLogList(array $params = []): array
    {
        $query = TaskLog::query()->with('task:id,name,type');

        if (!empty($params['task_id'])) {
            $query->where('task_id', (int) $params['task_id']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', (int) $params['status']);
        }

        $page = (int) ($params['page'] ?? 1);
        $pageSize = (int) ($params['page_size'] ?? 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'list' => $list,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 创建任务
     */
    public function createTask(array $data): Task
    {
        $data['next_run_at'] = $this->calculateNextRunAt($data['cron_expression']);

        return Task::create($data);
    }

    /**
     * 更新任务
     */
    public function updateTask(Task $task, array $data): Task
    {
        // 如果 cron 表达式变更，重新计算下次执行时间
        if (isset($data['cron_expression']) && $data['cron_expression'] !== $task->cron_expression) {
            $data['next_run_at'] = $this->calculateNextRunAt($data['cron_expression']);
        }

        $task->update($data);

        return $task->fresh();
    }

    /**
     * 删除任务及其日志
     */
    public function deleteTask(Task $task): void
    {
        TaskLog::where('task_id', $task->id)->delete();
        $task->delete();
    }

    /**
     * 切换任务状态
     */
    public function toggleStatus(Task $task): Task
    {
        $task->status = $task->status === Task::STATUS_ENABLED
            ? Task::STATUS_DISABLED
            : Task::STATUS_ENABLED;

        if ($task->status === Task::STATUS_ENABLED) {
            $task->next_run_at = $this->calculateNextRunAt($task->cron_expression);
        }

        $task->save();

        return $task->fresh();
    }
}
