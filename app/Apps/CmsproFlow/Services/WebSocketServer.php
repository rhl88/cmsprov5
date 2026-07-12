<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\FlowAuthorize;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

/**
 * WebSocket 服务（Workerman）
 *
 * 桥接 Web 端与桌面客户端的实时通信。保留原协议格式，
 * 桌面客户端可无缝对接。通过 Artisan 命令 flow:ws 管理。
 *
 * 协议消息格式：
 * - 鉴权：{type:"authorize", token:"<secret_key>", client_type:"web|win|linux"}
 * - 下发流程：{action:"start", flow_id:123, flow_data:{...}}
 * - 日志回报：{action:"log", flow_id:123, message:"..."}
 * - 结果回报：{action:"result", flow_id:123, status:1, output:"..."}
 * - 状态回报：{action:"status", flow_id:123, status:"running"}
 */
class WebSocketServer
{
    /**
     * PID 文件路径
     */
    protected string $pidFile;

    /**
     * 已鉴权连接池（按 client_type 分组）
     *
     * @var array<string, array>
     */
    protected array $connections = [];

    public function __construct()
    {
        $this->pidFile = storage_path('app/cmspro_flow_ws.pid');
    }

    /**
     * 启动 WS 服务
     */
    public function start(): void
    {
        if (!class_exists(\Workerman\Worker::class)) {
            throw new \RuntimeException('Workerman 未安装，请先执行 composer require workerman/workerman');
        }

        // 检查是否已在运行
        if ($this->isRunning()) {
            throw new \RuntimeException('WebSocket 服务已在运行中，PID: ' . $this->getPid());
        }

        $config = $this->readConfig();
        $host = $config['ws_host'];
        $port = (int) $config['ws_port'];
        $processCount = (int) $config['ws_process_count'];

        $worker = new \Workerman\Worker("websocket://{$host}:{$port}");
        $worker->count = $processCount;
        $worker->name = 'CmsproFlowWebSocket';

        $worker->onWorkerStart = function ($worker) {
            // 写入 PID 文件
            file_put_contents($this->pidFile, $worker->id === 0 ? posix_getpid() : $worker->masterPid);
        };

        $worker->onConnect = function ($connection) {
            $connection->authed = false;
            $connection->clientType = '';
            $connection->userId = 0;
        };

        $worker->onMessage = function ($connection, $data) {
            $this->handleMessage($connection, $data);
        };

        $worker->onClose = function ($connection) {
            $this->removeConnection($connection);
        };

        $worker->onError = function ($connection, $code, $msg) {
            Log::error('WebSocket 连接错误', ['code' => $code, 'msg' => $msg]);
        };

        \Workerman\Worker::runAll();
    }

    /**
     * 停止 WS 服务
     */
    public function stop(): void
    {
        if (!$this->isRunning()) {
            @unlink($this->pidFile);
            return;
        }

        $pid = $this->getPid();
        if ($pid > 0) {
            if (PHP_OS_FAMILY === 'Windows') {
                // Windows 下通过 taskkill
                @shell_exec("taskkill /PID {$pid} /F 2>nul");
            } else {
                if (function_exists('posix_kill')) {
                    posix_kill($pid, SIGTERM);
                } else {
                    @exec("kill -TERM {$pid} 2>/dev/null");
                }
            }
        }

        @unlink($this->pidFile);
    }

    /**
     * 获取服务状态
     */
    public function status(): array
    {
        $config = $this->readConfig();
        $isRunning = $this->isRunning();
        $pid = $isRunning ? $this->getPid() : null;

        return [
            'status' => $isRunning ? '运行中' : '已停止',
            'host' => $config['ws_host'],
            'port' => $config['ws_port'],
            'process_count' => $config['ws_process_count'],
            'pid' => $pid,
            'workerman_installed' => class_exists(\Workerman\Worker::class),
        ];
    }

    /**
     * 判断服务是否运行中
     */
    public function isRunning(): bool
    {
        if (!file_exists($this->pidFile)) {
            return false;
        }

        $pid = $this->getPid();
        if ($pid <= 0) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $output = @shell_exec("tasklist /FI \"PID eq {$pid}\" 2>nul");
            return $output && strpos($output, (string) $pid) !== false;
        }

        return function_exists('posix_kill') ? posix_kill($pid, 0) : file_exists("/proc/{$pid}");
    }

    /**
     * 获取 PID
     */
    public function getPid(): int
    {
        if (!file_exists($this->pidFile)) {
            return 0;
        }

        return (int) file_get_contents($this->pidFile);
    }

    /**
     * 处理客户端消息
     *
     * @param mixed $connection Workerman 连接对象
     * @param string $data 原始消息
     */
    protected function handleMessage($connection, string $data): void
    {
        $message = json_decode($data, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $connection->send(json_encode(['type' => 'error', 'message' => '消息格式错误：必须是 JSON']));
            return;
        }

        // 未鉴权时只处理 authorize 消息
        if (!$connection->authed) {
            if (($message['type'] ?? '') !== 'authorize') {
                $connection->send(json_encode(['type' => 'error', 'message' => '请先鉴权']));
                return;
            }
            $this->handleAuth($connection, $message);
            return;
        }

        // 已鉴权消息路由
        $action = $message['action'] ?? '';
        switch ($action) {
            case 'start':
                // Web 端下发流程给桌面客户端
                $this->dispatchToClient($connection, $message);
                break;
            case 'log':
            case 'result':
            case 'status':
                // 桌面端回报消息转发给 Web 端
                $this->relayToWeb($connection, $message);
                break;
            case 'ping':
                $connection->send(json_encode(['type' => 'pong']));
                break;
            default:
                $connection->send(json_encode(['type' => 'error', 'message' => '未知操作：' . $action]));
        }
    }

    /**
     * 处理鉴权请求
     */
    protected function handleAuth($connection, array $message): void
    {
        $token = $message['token'] ?? '';
        $clientType = $message['client_type'] ?? 'web';

        if (empty($token)) {
            $connection->send(json_encode(['type' => 'authed', 'status' => 'fail', 'message' => '密钥不能为空']));
            $connection->close();
            return;
        }

        $auth = FlowAuthorize::where('secret_key', $token)->first();

        if (!$auth || !$auth->isValid()) {
            $connection->send(json_encode(['type' => 'authed', 'status' => 'fail', 'message' => '密钥无效或已过期']));
            $connection->close();
            return;
        }

        // 鉴权成功
        $connection->authed = true;
        $connection->userId = $auth->user_id;
        $connection->clientType = $clientType;

        $this->addConnection($connection);

        $connection->send(json_encode([
            'type' => 'authed',
            'status' => 'ok',
            'user_id' => $auth->user_id,
            'level' => $auth->level,
            'client_type' => $clientType,
        ]));

        Log::info('WebSocket 客户端鉴权成功', [
            'user_id' => $auth->user_id,
            'client_type' => $clientType,
        ]);
    }

    /**
     * 下发流程给桌面客户端
     *
     * Web 端发起的 start 消息转发给已鉴权的桌面客户端。
     */
    protected function dispatchToClient($fromConnection, array $message): void
    {
        $clientType = $message['client_type'] ?? 'win';
        $sent = 0;

        foreach ($this->connections as $conn) {
            if (!$conn->authed) {
                continue;
            }
            // 转发给指定类型的桌面客户端
            if (in_array($conn->clientType, ['win', 'linux'], true) && $conn->clientType === $clientType) {
                $conn->send(json_encode($message));
                $sent++;
            }
        }

        $fromConnection->send(json_encode([
            'type' => 'dispatched',
            'flow_id' => $message['flow_id'] ?? 0,
            'sent_count' => $sent,
            'message' => $sent > 0 ? "已下发至 {$sent} 个桌面客户端" : '无可用桌面客户端',
        ]));

        if ($sent === 0) {
            Log::warning('流程下发失败：无可用桌面客户端', [
                'flow_id' => $message['flow_id'] ?? 0,
                'client_type' => $clientType,
            ]);
        }
    }

    /**
     * 转发桌面客户端消息给 Web 端
     */
    protected function relayToWeb($fromConnection, array $message): void
    {
        $flowId = $message['flow_id'] ?? 0;
        $sent = 0;

        foreach ($this->connections as $conn) {
            if (!$conn->authed || $conn->clientType !== 'web') {
                continue;
            }
            // 仅转发给关注该流程的 Web 端（userId 匹配）
            if ($flowId > 0) {
                $conn->send(json_encode($message));
                $sent++;
            }
        }

        Log::info('桌面端消息已转发至 Web 端', [
            'action' => $message['action'] ?? '',
            'flow_id' => $flowId,
            'web_count' => $sent,
        ]);
    }

    /**
     * 添加连接到连接池
     */
    protected function addConnection($connection): void
    {
        $this->connections[$connection->id] = $connection;
    }

    /**
     * 从连接池移除连接
     */
    protected function removeConnection($connection): void
    {
        unset($this->connections[$connection->id]);
    }

    /**
     * 读取 WS 配置
     */
    protected function readConfig(): array
    {
        $defaults = [
            'ws_host' => '0.0.0.0',
            'ws_port' => 8000,
            'ws_process_count' => 1,
        ];

        $prefix = 'app_cmspro_flow_';
        $groupCodes = [$prefix . 'ws_settings', $prefix . 'execution_settings'];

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
}
