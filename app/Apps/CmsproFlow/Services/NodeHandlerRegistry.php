<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Services\NodeHandlers\AiHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\ApiHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\AppCallHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\CodeHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\DatabaseHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\DeleteFileHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\DownloadHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\EndHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\FileCopyHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\FileExportHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\FileImportHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\FolderOpenHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\FolderPutHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\HttpHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\NodeHandlerInterface;
use App\Apps\CmsproFlow\Services\NodeHandlers\RelayHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\StartHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\UnzipHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\UploadHandler;
use App\Apps\CmsproFlow\Services\NodeHandlers\ZipHandler;

/**
 * 节点处理器注册表
 *
 * 管理所有节点处理器的注册与查询。
 * 内置处理器在构造时自动注册，扩展处理器通过 register() 动态注册。
 */
class NodeHandlerRegistry
{
    /**
     * 已注册的处理器实例 [alias => handler]
     *
     * @var array<string, NodeHandlerInterface>
     */
    protected array $handlers = [];

    /**
     * 钩子回调 [event => callable[]]
     *
     * @var array<string, callable[]>
     */
    protected array $hooks = [];

    public function __construct()
    {
        $this->registerBuiltins();
    }

    /**
     * 注册内置处理器
     */
    protected function registerBuiltins(): void
    {
        $builtins = [
            new StartHandler(),
            new EndHandler(),
            new RelayHandler(),
            new HttpHandler(),
            new DatabaseHandler(),
            new ApiHandler(),
            new AppCallHandler(),
            new AiHandler(),
            new CodeHandler(),
            new FileImportHandler(),
            new FileExportHandler(),
            new DownloadHandler(),
            new UploadHandler(),
            new FileCopyHandler(),
            new FolderOpenHandler(),
            new FolderPutHandler(),
            new DeleteFileHandler(),
            new ZipHandler(),
            new UnzipHandler(),
        ];

        foreach ($builtins as $handler) {
            $this->handlers[$handler->getAlias()] = $handler;
        }
    }

    /**
     * 注册自定义节点处理器
     *
     * @param string              $alias  节点应用别名
     * @param NodeHandlerInterface $handler 处理器实例
     */
    public function register(string $alias, NodeHandlerInterface $handler): void
    {
        $this->handlers[$alias] = $handler;
    }

    /**
     * 获取节点处理器
     *
     * @param string $alias 节点应用别名
     * @return NodeHandlerInterface|null
     */
    public function getHandler(string $alias): ?NodeHandlerInterface
    {
        return $this->handlers[$alias] ?? null;
    }

    /**
     * 判断节点是否支持在线执行
     */
    public function hasHandler(string $alias): bool
    {
        return isset($this->handlers[$alias]);
    }

    /**
     * 获取所有已注册的节点别名
     *
     * @return string[]
     */
    public function registeredAliases(): array
    {
        return array_keys($this->handlers);
    }

    /**
     * 注册钩子
     *
     * @param string   $event    事件名（before/after/error）
     * @param callable $callback 回调函数
     */
    public function hook(string $event, callable $callback): void
    {
        $this->hooks[$event][] = $callback;
    }

    /**
     * 触发钩子
     *
     * @param string $event  事件名
     * @param array  $params 参数
     * @return array 钩子可能修改的参数
     */
    public function triggerHook(string $event, array $params = []): array
    {
        if (empty($this->hooks[$event])) {
            return $params;
        }

        foreach ($this->hooks[$event] as $callback) {
            $result = $callback($params);
            if (is_array($result)) {
                $params = $result;
            }
        }

        return $params;
    }
}
