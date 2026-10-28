<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\AdminNotificationRead;
use App\Models\AdminTodoRead;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 后台消息通知服务。
 *
 * 两类数据源：
 * 1. 推送型：push() 写入 admin_notifications，有历史、按管理员独立已读；
 * 2. 聚合型：HookManager Filter 'admin.notifications.todos' 实时收集各应用待办，
 *    数量归零自动消失，无已读概念。
 *
 * 权限过滤：permission_code 非空的条目仅对拥有该权限码的管理员（或超管）可见。
 */
class NotificationService
{
    public const LEVELS = ['info', 'success', 'warning', 'error'];

    public const TODO_HOOK = 'admin.notifications.todos';

    public function __construct(protected HookManager $hooks)
    {
    }

    /**
     * 推送一条通知。
     *
     * @param array $data title 必填；content/link/app_id/permission_code 可选；level 默认 info
     * @return array 写入后的通知数组（含 id）
     */
    public function push(array $data): array
    {
        if (empty($data['title']) || ! is_string($data['title'])) {
            throw new \InvalidArgumentException('通知标题不能为空');
        }

        $level = $data['level'] ?? 'info';
        if (! in_array($level, self::LEVELS, true)) {
            throw new \InvalidArgumentException('无效的通知级别：'.$level);
        }

        $now = Carbon::now()->format('Y-m-d H:i:s');
        $row = AdminNotification::create([
            'app_id' => $data['app_id'] ?? null,
            'level' => $level,
            'title' => mb_substr($data['title'], 0, 100),
            'content' => isset($data['content']) ? mb_substr((string) $data['content'], 0, 500) : null,
            'link' => $data['link'] ?? null,
            'permission_code' => $data['permission_code'] ?? null,
            'create_time' => $now,
            'update_time' => $now,
        ]);

        return $row->toArray();
    }

    /**
     * 聚合各应用注册的待办条目（含权限过滤、key 去重、数量归零过滤、异常容错）。
     */
    public function todos(): array
    {
        $todos = $this->aggregateTodoEntries();

        // 已读过滤：点击条目后记录的已见数量 seen_count ≥ 当前数量时，
        // 该条目在面板与徽标中一并消失（与「归零自动消失」同源）；
        // 业务量减少时已见量收敛到当前量，之后新增的数量恢复显示
        $userId = $this->currentUserId();
        $seenMap = AdminTodoRead::where('user_id', $userId)->pluck('seen_count', 'todo_key');
        $result = [];
        foreach ($todos as $entry) {
            $seenCount = (int) ($seenMap[$entry['key']] ?? 0);
            if ($seenCount > $entry['count']) {
                $seenCount = $entry['count'];
                AdminTodoRead::where('user_id', $userId)
                    ->where('todo_key', $entry['key'])
                    ->update(['seen_count' => $seenCount, 'update_time' => Carbon::now()->format('Y-m-d H:i:s')]);
            }
            if ($entry['count'] <= $seenCount) {
                continue;
            }
            $entry['seen'] = $seenCount;
            $result[] = $entry;
        }

        return $result;
    }

    /**
     * 全量待办条目（聚合 + 权限过滤 + 去重容错，但不做已读过滤）。
     *
     * 供通知中心窗口「全部待办（含已读）」视图使用：已读条目仍需展示（标注已读状态），
     * 已读判定由调用方结合 AdminTodoRead 的 seen_count 计算。
     */
    public function allTodos(): array
    {
        return $this->aggregateTodoEntries();
    }

    /**
     * 聚合原始待办条目：hook 收集 + 字段校验 + 权限过滤 + key 去重 + 数量归零过滤 + 异常容错。
     */
    protected function aggregateTodoEntries(): array
    {
        $raw = $this->applyTodoFilters();
        if (! is_array($raw)) {
            return [];
        }

        $seen = [];
        $todos = [];
        foreach ($raw as $item) {
            try {
                if (! is_array($item)) {
                    continue;
                }
                $key = $item['key'] ?? null;
                $title = $item['title'] ?? null;
                $count = $item['count'] ?? null;
                $link = $item['link'] ?? null;
                if (! is_string($key) || $key === '' || ! is_string($title) || $title === '' || ! is_string($link) || $link === '') {
                    continue;
                }
                if (! is_int($count) || $count < 0) {
                    continue;
                }
                // 数量归零的条目直接过滤：待办「归零自动消失」的契约在后端统一兑现，
                // 面板/徽标/通知中心页均不再收到 0 条目，避免展示「标题 0」的空待办
                if ($count === 0) {
                    continue;
                }
                if (isset($seen[$key])) {
                    continue;
                }
                $entry = [
                    'key' => $key,
                    'title' => $title,
                    'count' => $count,
                    'link' => $link,
                ];
                if (! empty($item['permission_code']) && is_string($item['permission_code'])) {
                    $entry['permission_code'] = $item['permission_code'];
                }
                if (! $this->passesPermission($entry['permission_code'] ?? null)) {
                    continue;
                }
                $seen[$key] = true;
                $todos[] = $entry;
            } catch (Throwable $e) {
                Log::warning('通知待办钩子条目异常', [
                    'hook' => self::TODO_HOOK,
                    'key' => $key ?? null,
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }
        }

        return $todos;
    }

    /**
     * 逐个执行待办钩子回调：单个回调抛异常仅记录日志，不中断后续回调聚合。
     */
    protected function applyTodoFilters(): array
    {
        $entries = $this->hooks->getRegisteredHooks()['filters'][self::TODO_HOOK] ?? [];
        $value = [];
        foreach ($entries as $entry) {
            try {
                $result = call_user_func($entry['callback'], $value);
                if (is_array($result)) {
                    $value = $result;
                }
            } catch (Throwable $e) {
                Log::warning('通知待办钩子回调异常', [
                    'hook' => self::TODO_HOOK,
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }
        }

        return $value;
    }

    /**
     * 下拉面板数据：待办 + 最近 10 条可见推送 + 未读数。
     */
    public function panel(): array
    {
        return [
            'todos' => $this->todos(),
            'notifications' => $this->visibleQuery()
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->map(fn (AdminNotification $n) => $this->present($n))
                ->all(),
            'unread' => $this->unreadCount(),
        ];
    }

    /**
     * 顶栏徽标：未读推送数 + 待办未读增量。
     *
     * todos() 已过滤已读（数量 ≤ 已见量）与归零条目，
     * 剩余条目对徽标的贡献 = 当前数量 - 已见数量（新增量提醒）。
     */
    public function badge(): array
    {
        $todoTotal = 0;
        foreach ($this->todos() as $todo) {
            $todoTotal += $todo['count'] - (int) ($todo['seen'] ?? 0);
        }

        return [
            'unread' => $this->unreadCount(),
            'todo_total' => $todoTotal,
        ];
    }

    /**
     * 标记待办条目已读：记录当前用户点击时已见的数量（user_id + todo_key 唯一，upsert 幂等）。
     */
    public function markTodoRead(string $key, int $count): void
    {
        if ($key === '' || $count < 0) {
            return;
        }

        AdminTodoRead::updateOrCreate(
            ['user_id' => $this->currentUserId(), 'todo_key' => mb_substr($key, 0, 150)],
            ['seen_count' => $count]
        );
    }

    /**
     * 通知中心页分页列表。筛选：level / is_read / source(=system|app)。
     *
     * @return array{items: array, pagination: array}
     */
    public function paginate(array $filters): array
    {
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 15)));
        $query = $this->visibleQuery()->select('admin_notifications.*');

        if (! empty($filters['level']) && in_array($filters['level'], self::LEVELS, true)) {
            $query->where('level', $filters['level']);
        }
        if (isset($filters['source']) && $filters['source'] !== '') {
            if ($filters['source'] === 'app') {
                $query->whereNotNull('app_id');
            } else {
                $query->whereNull('app_id');
            }
        }
        $userId = $this->currentUserId();
        if (array_key_exists('is_read', $filters) && $filters['is_read'] !== '' && $filters['is_read'] !== null) {
            $isRead = (bool) $filters['is_read'];
            if ($isRead) {
                $query->whereHas('reads', fn ($q) => $q->where('user_id', $userId));
            } else {
                $query->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $userId));
            }
        }

        $page = $query->orderByDesc('id')->paginate($perPage);

        return [
            'items' => collect($page->items())->map(fn (AdminNotification $n) => $this->present($n))->all(),
            'pagination' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ];
    }

    /**
     * 当前用户未读推送数。
     */
    public function unreadCount(): int
    {
        return $this->visibleQuery()
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $this->currentUserId()))
            ->count();
    }

    /**
     * 标记单条已读。仅对当前用户可见的通知生效；唯一键冲突自动忽略，幂等并发安全。
     */
    public function markRead(int $id): void
    {
        $exists = (clone $this->visibleQuery())->where('id', $id)->exists();
        if (! $exists) {
            return;
        }
        DB::table('admin_notification_reads')->insertOrIgnore([
            'notification_id' => $id,
            'user_id' => $this->currentUserId(),
            'create_time' => Carbon::now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 全部已读：将当前用户可见的未读通知批量补齐已读记录。
     */
    public function markAllRead(): void
    {
        $now = Carbon::now()->format('Y-m-d H:i:s');
        $rows = $this->visibleQuery()
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $this->currentUserId()))
            ->pluck('id')
            ->map(fn ($id) => [
                'notification_id' => $id,
                'user_id' => $this->currentUserId(),
                'create_time' => $now,
            ])
            ->all();

        if (! empty($rows)) {
            DB::table('admin_notification_reads')->insertOrIgnore($rows);
        }
    }

    /**
     * 删除单条通知及其已读记录。仅可删除当前用户可见的通知。
     */
    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $notification = $this->visibleQuery()->where('id', $id)->first();
            if (! $notification) {
                return;
            }
            AdminNotificationRead::where('notification_id', $id)->delete();
            $notification->delete();
        });
    }

    /**
     * 应用卸载后清理其推送型通知（监听 app.uninstalled）。
     */
    public function handleAppUninstalled(string $appId): void
    {
        DB::transaction(function () use ($appId) {
            $ids = AdminNotification::where('app_id', $appId)->pluck('id');
            if ($ids->isNotEmpty()) {
                AdminNotificationRead::whereIn('notification_id', $ids)->delete();
                AdminNotification::whereIn('id', $ids)->delete();
            }
        });
    }

    /**
     * 当前用户可见的通知基础查询（permission_code 过滤）。
     */
    protected function visibleQuery()
    {
        $user = Auth::guard('admin')->user();
        $query = AdminNotification::query();

        if ($user && ! $user->isSuperAdmin()) {
            $codes = array_values((array) $user->getAllPermissions());
            $query->where(function ($q) use ($codes) {
                $q->whereNull('permission_code')->orWhereIn('permission_code', $codes);
            });
        }

        return $query;
    }

    /**
     * 待办条目权限判定。
     */
    protected function passesPermission(?string $code): bool
    {
        if ($code === null) {
            return true;
        }
        $user = Auth::guard('admin')->user();
        if (! $user) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }

        return in_array($code, array_values((array) $user->getAllPermissions()), true);
    }

    protected function currentUserId(): int
    {
        return (int) (Auth::guard('admin')->id() ?? 0);
    }

    /**
     * 附加 is_read 标记的展示结构。
     */
    protected function present(AdminNotification $n): array
    {
        $arr = $n->toArray();
        $arr['is_read'] = AdminNotificationRead::where('notification_id', $n->id)
            ->where('user_id', $this->currentUserId())
            ->exists();

        return $arr;
    }
}
