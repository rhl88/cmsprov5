<?php

namespace App\Apps\CmsproFlow\Console;

use App\Apps\CmsproFlow\Services\WebSocketServer;
use Illuminate\Console\Command;

class WebSocketServerCommand extends Command
{
    protected $signature = 'flow:ws {action : 操作类型 start|stop|restart|status}';

    protected $description = '管理工作流 WebSocket 服务（Workerman）';

    public function handle(WebSocketServer $server): int
    {
        $action = $this->argument('action');

        return match ($action) {
            'start' => $this->startServer($server),
            'stop' => $this->stopServer($server),
            'restart' => $this->restartServer($server),
            'status' => $this->statusServer($server),
            default => $this->invalidAction($action),
        };
    }

    protected function startServer(WebSocketServer $server): int
    {
        $this->info('正在启动 WebSocket 服务...');

        try {
            $server->start();
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("启动失败：{$e->getMessage()}");
            return self::FAILURE;
        }
    }

    protected function stopServer(WebSocketServer $server): int
    {
        $this->info('正在停止 WebSocket 服务...');

        try {
            $server->stop();
            $this->info('WebSocket 服务已停止');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("停止失败：{$e->getMessage()}");
            return self::FAILURE;
        }
    }

    protected function restartServer(WebSocketServer $server): int
    {
        $this->info('正在重启 WebSocket 服务...');

        try {
            $server->stop();
            $server->start();
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("重启失败：{$e->getMessage()}");
            return self::FAILURE;
        }
    }

    protected function statusServer(WebSocketServer $server): int
    {
        $status = $server->status();

        $this->info("WebSocket 服务状态：{$status['status']}");
        $this->line("监听地址：{$status['host']}:{$status['port']}");
        $this->line("进程数：{$status['process_count']}");

        if (isset($status['connections'])) {
            $this->line("当前连接数：{$status['connections']}");
        }

        return self::SUCCESS;
    }

    protected function invalidAction(string $action): int
    {
        $this->error("无效操作：{$action}，支持的操作：start|stop|restart|status");

        return self::FAILURE;
    }
}
