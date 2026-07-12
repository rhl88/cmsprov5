<?php

namespace App\Apps\CmsproFlow\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use App\Models\ConfigGroup;
use App\Services\AppManagerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * 工作流后台管理：WebSocket 服务
 *
 * 提供 WS 配置查看/保存、服务状态查询、启停控制。
 * 服务启停通过异步执行 artisan 命令 flow:ws 实现，避免阻塞 Web 请求。
 */
class WebSocketController extends Controller
{
    /**
     * 配置项 code 前缀（与 AppManagerService 生成规则一致）
     */
    protected const CONFIG_PREFIX = 'app_cmspro_flow_';

    /**
     * WS 服务配置页面
     */
    public function index()
    {
        return view('cmspro.flow::admin.websocket.index');
    }

    /**
     * 读取 WS 配置 API
     */
    public function getConfig()
    {
        $config = $this->readConfig();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $config,
        ]);
    }

    /**
     * 保存 WS 配置 API
     */
    public function saveConfig(Request $request)
    {
        $data = $request->validate([
            'ws_host' => 'required|string|max:64',
            'ws_port' => 'required|integer|min:1|max:65535',
            'ws_process_count' => 'required|integer|min:1|max:64',
            'node_timeout' => 'required|integer|min:5|max:3600',
            'flow_timeout' => 'required|integer|min:30|max:86400',
            'max_concurrent' => 'required|integer|min:1|max:100',
        ]);

        $appManager = app(AppManagerService::class);
        $result = $appManager->saveAppConfig('cmspro.flow', $data);

        return response()->json($result);
    }

    /**
     * 获取 WS 服务运行状态
     */
    public function status()
    {
        $config = $this->readConfig();
        $pidFile = storage_path('app/cmspro_flow_ws.pid');
        $isRunning = file_exists($pidFile);
        $pid = $isRunning ? (int) file_get_contents($pidFile) : null;

        // Windows 下无 posix_kill，通过进程存在判断
        $actuallyRunning = false;
        if ($isRunning && $pid > 0) {
            if (PHP_OS_FAMILY === 'Windows') {
                $cmd = "tasklist /FI \"PID eq {$pid}\" 2>nul";
                $output = @shell_exec($cmd);
                $actuallyRunning = $output && strpos($output, (string) $pid) !== false;
            } else {
                $actuallyRunning = function_exists('posix_kill') ? posix_kill($pid, 0) : file_exists("/proc/{$pid}");
            }
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'status' => $actuallyRunning ? 'running' : 'stopped',
                'status_name' => $actuallyRunning ? '运行中' : '已停止',
                'pid' => $actuallyRunning ? $pid : null,
                'host' => $config['ws_host'] ?? '0.0.0.0',
                'port' => $config['ws_port'] ?? 8000,
                'process_count' => $config['ws_process_count'] ?? 1,
                'workerman_installed' => class_exists(\Workerman\Worker::class),
            ],
        ]);
    }

    /**
     * 启动 WS 服务
     *
     * 通过异步执行 artisan 命令启动，避免阻塞 Web 请求。
     */
    public function start()
    {
        if (!class_exists(\Workerman\Worker::class)) {
            return response()->json([
                'code' => 1,
                'message' => 'Workerman 未安装，请先执行 composer require workerman/workerman',
            ]);
        }

        $pidFile = storage_path('app/cmspro_flow_ws.pid');
        if (file_exists($pidFile)) {
            $pid = (int) file_get_contents($pidFile);
            if ($pid > 0 && $this->isProcessAlive($pid)) {
                return response()->json(['code' => 1, 'message' => 'WS 服务已在运行中']);
            }
            @unlink($pidFile);
        }

        // 异步启动 artisan 命令
        $artisan = base_path('artisan');
        $command = PHP_OS_FAMILY === 'Windows'
            ? "start /B php {$artisan} flow:ws start > nul 2>&1"
            : "php {$artisan} flow:ws start > /dev/null 2>&1 &";

        try {
            if (PHP_OS_FAMILY === 'Windows') {
                pclose(popen($command, 'w'));
            } else {
                exec($command);
            }

            return response()->json([
                'code' => 0,
                'message' => 'WS 服务启动指令已发送',
            ]);
        } catch (\Throwable $e) {
            Log::error('WS 服务启动失败', ['error' => $e->getMessage()]);

            return response()->json([
                'code' => 1,
                'message' => '启动失败：' . $e->getMessage(),
            ]);
        }
    }

    /**
     * 停止 WS 服务
     */
    public function stop()
    {
        try {
            // 同步执行 stop（很快，不阻塞）
            Artisan::call('flow:ws stop');

            return response()->json([
                'code' => 0,
                'message' => 'WS 服务已停止',
            ]);
        } catch (\Throwable $e) {
            Log::error('WS 服务停止失败', ['error' => $e->getMessage()]);

            return response()->json([
                'code' => 1,
                'message' => '停止失败：' . $e->getMessage(),
            ]);
        }
    }

    /**
     * 读取应用配置项
     */
    protected function readConfig(): array
    {
        $defaults = [
            'ws_host' => '0.0.0.0',
            'ws_port' => 8000,
            'ws_process_count' => 1,
            'node_timeout' => 60,
            'flow_timeout' => 600,
            'max_concurrent' => 5,
        ];

        $groupCodes = [
            self::CONFIG_PREFIX . 'ws_settings',
            self::CONFIG_PREFIX . 'execution_settings',
        ];

        $items = ConfigItem::whereIn('group_id', function ($q) use ($groupCodes) {
            $q->select('id')->from('config_groups')->whereIn('code', $groupCodes);
        })->pluck('value', 'code');

        $config = $defaults;
        foreach ($items as $code => $value) {
            if (array_key_exists($code, $config)) {
                $config[$code] = $value;
            }
        }

        return $config;
    }

    /**
     * 判断进程是否存活
     */
    protected function isProcessAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $output = @shell_exec("tasklist /FI \"PID eq {$pid}\" 2>nul");

            return $output && strpos($output, (string) $pid) !== false;
        }

        return function_exists('posix_kill') ? posix_kill($pid, 0) : file_exists("/proc/{$pid}");
    }
}
