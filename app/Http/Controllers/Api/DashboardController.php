<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppStatus;
use App\Http\Controllers\Controller;
use App\Models\AppModel;
use App\Services\AppIconService;
use App\Services\HookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        try {
            $userCount = DB::table('admin_users')->count();
            $roleCount = DB::table('admin_roles')->count();
            $menuCount = DB::table('admin_menus')->count();
            $attachmentCount = DB::table('attachments')->count() ?? 0;

            $stats = [
                'user_count' => $userCount,
                'role_count' => $roleCount,
                'menu_count' => $menuCount,
                'attachment_count' => $attachmentCount,
            ];

            // 仪表盘统计钩子：允许应用注入自定义统计卡片
            $stats = app(HookManager::class)->applyFilter('dashboard.stats', $stats);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 1,
                'message' => '获取统计数据失败',
                'data' => [
                    'user_count' => 0,
                    'role_count' => 0,
                    'menu_count' => 0,
                    'attachment_count' => 0,
                ],
            ]);
        }
    }

    /**
     * 仪表盘应用卡片数据：已启用应用 + 各自的后台菜单（admin 终端）
     * 菜单可见性口径与 ConfigController::menus 一致：非超管按角色授权过滤并补全祖先菜单
     */
    public function apps(): JsonResponse
    {
        try {
            $user = auth('admin')->user();

            // 排序口径与应用列表页「默认」模式一致：取最后安装、最近更新中较新的时间，最新在前
            $apps = AppModel::query()
                ->where('status', AppStatus::ENABLED)
                ->get(['app_id', 'name', 'icon', 'description', 'install_time', 'update_time', 'path', 'version'])
                ->sortByDesc(function ($app) {
                    $installTime = $app->install_time?->format('Y-m-d H:i:s') ?? '';
                    $updateTime = $app->update_time?->format('Y-m-d H:i:s') ?? '';
                    return $installTime > $updateTime ? $installTime : $updateTime;
                })
                ->values();

            $menus = $this->visibleAdminMenus($user, $apps->pluck('app_id')->all());

            // 菜单按 app_id 分组
            $grouped = [];
            foreach ($menus as $menu) {
                $grouped[$menu->app_id][] = $menu;
            }

            $data = [];
            $iconService = app(AppIconService::class);
            foreach ($apps as $app) {
                $data[] = [
                    'app_id' => $app->app_id,
                    'name' => $app->name,
                    'icon' => $app->icon,
                    'icon_url' => $iconService->urlFor($app),
                    'description' => $app->description,
                    'menus' => array_map(static fn ($m) => [
                        'id' => $m->id,
                        'parent_id' => $m->parent_id ?? 0,
                        'name' => $m->name,
                        'icon' => $m->icon ?? '',
                        'path' => $m->path ?? '',
                        'type' => $m->type,
                    ], $grouped[$app->app_id] ?? []),
                ];
            }

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $data,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 1,
                'message' => '获取应用列表失败',
                'data' => [],
            ]);
        }
    }

    /**
     * 当前管理员可见的应用后台菜单（admin 终端 + 启用 + 可见；非超管按角色授权并补全祖先）
     *
     * @return array<int, object> 平铺菜单列表（含 app_id 属性）
     */
    protected function visibleAdminMenus($user, array $appIds): array
    {
        if (empty($appIds)) {
            return [];
        }

        $baseQuery = fn () => DB::table('admin_menus')
            ->where('status', 1)
            ->where('visible', 1)
            ->whereIn('type', [1, 2]) // 仅目录/菜单，排除按钮
            ->where(function ($query) {
                $query->where('terminal_type', 'admin')->orWhereNull('terminal_type');
            })
            ->orderBy('sort');

        // 超管可见全部
        if ($user && $user->isSuperAdmin()) {
            return $baseQuery()->whereIn('app_id', $appIds)->get()->all();
        }

        // 非超管：仅返回当前用户角色被授予的菜单
        $roleIds = $user ? $user->roles()->pluck('admin_roles.id')->toArray() : [];
        if (empty($roleIds)) {
            return [];
        }

        $menus = $baseQuery()
            ->join('admin_role_menus', 'admin_menus.id', '=', 'admin_role_menus.menu_id')
            ->whereIn('admin_role_menus.role_id', $roleIds)
            ->whereIn('admin_menus.app_id', $appIds)
            ->select('admin_menus.*')
            ->distinct()
            ->get()
            ->keyBy('id')
            ->all();

        // 补全父级菜单：子菜单被授权时，其所有祖先菜单也需要显示（否则树形结构断裂）
        $allMenus = $baseQuery()->whereIn('app_id', $appIds)->get()->keyBy('id')->all();
        foreach ($menus as $menu) {
            $parentId = $menu->parent_id ?? 0;
            while ($parentId != 0 && !isset($menus[$parentId]) && isset($allMenus[$parentId])) {
                $menus[$parentId] = $allMenus[$parentId];
                $parentId = $allMenus[$parentId]->parent_id ?? 0;
            }
        }

        // 补全父级菜单后可能破坏 sort 顺序，重排保证渲染顺序稳定
        $menus = array_values($menus);
        usort($menus, fn ($a, $b) => ($a->sort ?? 0) <=> ($b->sort ?? 0));

        return $menus;
    }
}
