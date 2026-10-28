<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class HookManager
{
    protected array $actions = [];

    protected array $filters = [];

    public function registerAction(string $hook, callable $callback, int $priority = 10, ?string $appId = null): void
    {
        $this->actions[$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
            'app_id' => $appId,
        ];

        $this->sortHooks($this->actions[$hook]);
    }

    public function registerFilter(string $hook, callable $callback, int $priority = 10, ?string $appId = null): void
    {
        $this->filters[$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
            'app_id' => $appId,
        ];

        $this->sortHooks($this->filters[$hook]);
    }

    /**
     * 触发一个动作钩子
     *
     * 单个回调抛出的异常会被捕获并记录，随后继续执行链上的其余回调。
     * 若不做隔离，某个应用注册的钩子（如 admin.after_login）抛异常就会
     * 中断整条链，导致后续应用的钩子全部不执行，且异常一路上抛到框架
     * 顶层，使本与该应用无关的页面集体 500。
     */
    public function doAction(string $hook, mixed ...$args): void
    {
        if (! isset($this->actions[$hook])) {
            return;
        }

        foreach ($this->actions[$hook] as $entry) {
            try {
                call_user_func_array($entry['callback'], $args);
            } catch (\Throwable $e) {
                $this->reportHookFailure($hook, 'action', $entry, $e);
            }
        }
    }

    /**
     * 应用一个过滤钩子
     *
     * 某个回调抛异常时，赋值不会发生，$value 保持进入该回调之前的值，
     * 链条继续向后传递。这样即使某应用的 filter 出错，调用方仍能拿到
     * 有效的原值：admin.before_login 拿到的仍是用户提交的凭据，管理员
     * 可正常登录后台去禁用故障应用；menu.rendering 拿到的仍是菜单树，
     * 后台不会因此全页 500。
     */
    public function applyFilter(string $hook, mixed $value, mixed ...$args): mixed
    {
        if (! isset($this->filters[$hook])) {
            return $value;
        }

        foreach ($this->filters[$hook] as $entry) {
            try {
                $value = call_user_func($entry['callback'], $value, ...$args);
            } catch (\Throwable $e) {
                $this->reportHookFailure($hook, 'filter', $entry, $e);
            }
        }

        return $value;
    }

    public function removeHooksByApp(string $appId): void
    {
        $this->actions = $this->removeAppHooks($this->actions, $appId);
        $this->filters = $this->removeAppHooks($this->filters, $appId);
    }

    public function getRegisteredHooks(?string $appId = null): array
    {
        if ($appId !== null) {
            return [
                'actions' => $this->filterByAppId($this->actions, $appId),
                'filters' => $this->filterByAppId($this->filters, $appId),
            ];
        }

        return [
            'actions' => $this->actions,
            'filters' => $this->filters,
        ];
    }

    /**
     * 记录钩子回调执行失败
     *
     * 日志写入自身也用 try-catch 兜底：磁盘写满等场景下若 Log 抛异常，
     * 会把故障重新上抛，恰好破坏调用方所依赖的「异常不逃逸」承诺。
     * 记录 app_id 便于直接定位是哪个应用注册的钩子出了问题。
     */
    protected function reportHookFailure(string $hook, string $type, array $entry, \Throwable $e): void
    {
        try {
            Log::error('钩子回调执行失败，已跳过该回调并继续执行钩子链', [
                'hook' => $hook,
                'type' => $type,
                'app_id' => $entry['app_id'] ?? null,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'location' => $e->getFile() . ':' . $e->getLine(),
            ]);
        } catch (\Throwable) {
            // 日志不可用时静默放弃，优先保证钩子链不中断
        }
    }

    protected function sortHooks(array &$hooks): void
    {
        usort($hooks, fn ($a, $b) => $a['priority'] <=> $b['priority']);
    }

    protected function removeAppHooks(array $hookGroups, string $appId): array
    {
        foreach ($hookGroups as $hook => &$entries) {
            $entries = array_values(array_filter(
                $entries,
                fn ($entry) => ($entry['app_id'] ?? null) !== $appId
            ));

            if (empty($entries)) {
                unset($hookGroups[$hook]);
            }
        }

        return $hookGroups;
    }

    protected function filterByAppId(array $hookGroups, string $appId): array
    {
        $result = [];

        foreach ($hookGroups as $hook => $entries) {
            $filtered = array_filter($entries, fn ($e) => ($e['app_id'] ?? null) === $appId);
            if (! empty($filtered)) {
                $result[$hook] = array_values($filtered);
            }
        }

        return $result;
    }
}
