<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\AdminMenu;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MenuService
{
    public function index(array $params)
    {
        $query = AdminMenu::orderBy('sort', 'asc')->orderBy('id', 'desc');

        if (! empty($params['terminal'])) {
            $query->where('terminal_type', $params['terminal']);
        }

        $menus = $query->get();
        $tree = $this->buildTree($menus->toArray());

        return ApiResponse::success($tree);
    }

    public function tree(?string $terminalType = null)
    {
        $query = AdminMenu::where('status', 1)->orderBy('sort', 'asc');

        if ($terminalType !== null && $terminalType !== '') {
            $query->where('terminal_type', $terminalType);
        }

        $menus = $query->get();
        $tree = $this->buildTree($menus->toArray());

        // 菜单渲染钩子：菜单管理页全量树同样允许应用扩展
        $tree = $this->hookManager()->applyFilter('menu.rendering', $tree);

        return ApiResponse::success($tree);
    }

    public function userMenus()
    {
        $user = auth('admin')->user();

        if ($user->isSuperAdmin()) {
            $menus = AdminMenu::where('status', 1)
                ->where('visible', 1)
                ->orderBy('sort', 'asc')
                ->get();
        } else {
            $menus = AdminMenu::whereHas('roles', function ($query) use ($user) {
                $query->whereIn('admin_roles.id', $user->roles->pluck('id'));
            })
                ->where('status', 1)
                ->where('visible', 1)
                ->orderBy('sort', 'asc')
                ->get();

            // 补全父级菜单：子菜单被授权时，其所有祖先菜单也需要显示（否则树形结构断裂），与后台 menus.json 逻辑一致
            $menuIds = $menus->pluck('id')->all();
            $missingIds = [];
            $allMenus = null;
            foreach ($menus as $menu) {
                $parentId = $menu->parent_id;
                while ($parentId != 0 && ! in_array($parentId, $menuIds)) {
                    $missingIds[] = $parentId;
                    $menuIds[] = $parentId;
                    if ($allMenus === null) {
                        $allMenus = AdminMenu::where('status', 1)->where('visible', 1)->get()->keyBy('id');
                    }
                    $parentId = isset($allMenus[$parentId]) ? $allMenus[$parentId]->parent_id : 0;
                }
            }

            if (! empty($missingIds)) {
                $parentMenus = AdminMenu::whereIn('id', array_unique($missingIds))
                    ->where('status', 1)
                    ->where('visible', 1)
                    ->orderBy('sort', 'asc')
                    ->get();
                $menus = $menus->merge($parentMenus)->sortBy('sort')->values();
            }
        }

        $tree = $this->buildTree($menus->toArray());

        // 菜单渲染钩子：允许应用动态注入或隐藏菜单项
        $tree = $this->hookManager()->applyFilter('menu.rendering', $tree);

        return ApiResponse::success($tree);
    }

    protected function buildTree(array $items, int $parentId = 0): array
    {
        $tree = [];
        foreach ($items as $item) {
            if (($item['parent_id'] ?? 0) == $parentId) {
                $children = $this->buildTree($items, $item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }

        return $tree;
    }

    public function store(array $data)
    {
        $menu = AdminMenu::create([
            'parent_id' => $data['parent_id'] ?? 0,
            'name' => $data['name'],
            'icon' => $data['icon'] ?? null,
            'path' => $data['path'] ?? null,
            'component' => $data['component'] ?? null,
            'open_type' => $data['open_type'] ?? '_iframe',
            'permission_code' => $data['permission_code'] ?? null,
            'type' => $data['type'] ?? 1,
            'visible' => $data['visible'] ?? 1,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? 1,
            'terminal_type' => $data['terminal_type'] ?? 'admin',
        ]);

        return ApiResponse::success($menu, '创建成功');
    }

    public function show(int $id)
    {
        $menu = AdminMenu::find($id);

        if (! $menu) {
            return ApiResponse::error(40302, '菜单不存在');
        }

        return ApiResponse::success($menu);
    }

    public function update(int $id, array $data)
    {
        $menu = AdminMenu::find($id);

        if (! $menu) {
            return ApiResponse::error(40302, '菜单不存在');
        }

        $menu->update([
            'parent_id' => $data['parent_id'] ?? $menu->parent_id,
            'name' => $data['name'],
            'icon' => $data['icon'] ?? $menu->icon,
            'path' => $data['path'] ?? $menu->path,
            'component' => $data['component'] ?? $menu->component,
            'open_type' => $data['open_type'] ?? $menu->open_type,
            'permission_code' => $data['permission_code'] ?? $menu->permission_code,
            'type' => $data['type'] ?? $menu->type,
            'visible' => $data['visible'] ?? $menu->visible,
            'sort' => $data['sort'] ?? $menu->sort,
            'status' => $data['status'] ?? $menu->status,
            'terminal_type' => $data['terminal_type'] ?? $menu->terminal_type,
        ]);

        return ApiResponse::success($menu, '更新成功');
    }

    public function destroy(int $id)
    {
        $menu = AdminMenu::find($id);

        if (! $menu) {
            return ApiResponse::error(40302, '菜单不存在');
        }

        if (AdminMenu::where('parent_id', $id)->exists()) {
            return ApiResponse::error(40303, '该菜单下有子菜单，不可删除');
        }

        DB::transaction(function () use ($menu) {
            $menu->roles()->detach();
            $menu->delete();
        });

        return ApiResponse::success(null, '删除成功');
    }

    public function updateVisible(int $id, int $visible)
    {
        $menu = AdminMenu::find($id);

        if (! $menu) {
            return ApiResponse::error(40302, '菜单不存在');
        }

        $menu->update(['visible' => $visible]);

        return ApiResponse::success($menu, $visible === 1 ? '显示成功' : '隐藏成功');
    }

    public function updateStatus(int $id, int $status)
    {
        $menu = AdminMenu::find($id);

        if (! $menu) {
            return ApiResponse::error(40302, '菜单不存在');
        }

        $menu->update(['status' => $status]);

        return ApiResponse::success($menu, $status === 1 ? '启用成功' : '禁用成功');
    }

    public function homeMenus()
    {
        $menus = AdminMenu::where('status', 1)
            ->where('visible', 1)
            ->where('terminal_type', 'home')
            ->orderBy('sort', 'asc')
            ->get(['id', 'parent_id', 'name', 'path', 'icon', 'sort', 'visible']);

        $tree = $this->buildTree($menus->toArray());

        // 菜单渲染钩子：前台导航同样允许应用扩展
        $tree = $this->hookManager()->applyFilter('menu.rendering', $tree);

        return ApiResponse::success($tree);
    }

    public function saveSort(array $ids, array $sorts)
    {
        foreach ($ids as $index => $id) {
            AdminMenu::where('id', $id)->update([
                'sort' => isset($sorts[$index]) ? intval($sorts[$index]) : 0,
            ]);
        }

        return ApiResponse::success(null, '排序保存成功');
    }

    /**
     * 批量移动菜单到指定父级下
     *
     * @param array $ids       待移动的菜单 ID 列表
     * @param int   $parentId  目标父级菜单 ID（0 表示顶级）
     */
    public function batchMove(array $ids, int $parentId)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($parentId !== 0) {
            $parent = AdminMenu::find($parentId);
            if (! $parent) {
                return ApiResponse::error(40302, '目标父级菜单不存在');
            }
        }

        $menus = AdminMenu::whereIn('id', $ids)->get();

        if ($menus->count() !== count($ids)) {
            return ApiResponse::error(40302, '存在无效的菜单');
        }

        // 应用菜单整体移动兜底：WebOS 拖拽应用卡片换顶级分类时，ids 可能收集到应用下的
        // 散叶子菜单（安装注册时应用的每一层菜单都写入了 app_id，旧版前端会把叶子自身
        // id 记为 app_node_id）。若逐个改挂目标分类，应用目录会被打散。此处将这些叶子
        // 升级为其所属应用的最外层节点，只改该节点 parent_id、子树随行。仅对「同一应用
        // 的多个叶子」形态生效，后台菜单管理的级联勾选/目录移动/单菜单移动保持原行为。
        $resolvedIds = $this->resolveAppRootMoveIds($menus, $ids);
        if ($resolvedIds !== $ids) {
            $ids = $resolvedIds;
            $menus = AdminMenu::whereIn('id', $ids)->get();
        }

        // 校验目标父级不能是待移动菜单自身或其子孙，避免形成环形引用
        if ($parentId !== 0 && $this->isDescendantOf($parentId, $ids)) {
            return ApiResponse::error(40303, '不能移动到自身或其子菜单下');
        }

        // 前端 treeTable 勾选父节点时会级联勾选全部子孙，若对集合内每个节点统一改父级，
        // 子树会被拍平到目标层级。此处只移动顶层节点（父级不在本次集合内），
        // 子孙节点 parent_id 不变，随父节点整体移动。
        $idSet = array_fill_keys($ids, true);
        $rootMenus = $menus->filter(fn (AdminMenu $menu) => ! isset($idSet[$menu->parent_id]));

        DB::transaction(function () use ($rootMenus, $parentId) {
            foreach ($rootMenus as $menu) {
                $menu->update(['parent_id' => $parentId]);
            }
        });

        return ApiResponse::success(null, '移动成功');
    }

    /**
     * 应用散叶子集合升级为应用根节点整体移动
     *
     * 触发条件（全部满足才升级，任一不满足保持原 ids 不变）：
     * 1. ids 至少 2 个（单菜单移动不升级）；
     * 2. 集合内所有菜单 app_id 一致且非空（跨应用/无应用标记的集合不升级）；
     * 3. 集合内任一节点都不存在子节点（后台级联勾选/目录移动必然含父节点，不升级；
     *    集合内祖先-后代关系也因此被排除）；
     * 4. 每个菜单的祖先链上都存在与自身 app_id 一致的上层节点，且所有菜单命中的
     *    最外层应用节点为同一个（即同一应用的根节点，且不在集合内）。
     *
     * 满足时返回 [应用根节点 id]，调用方以该 id 重新加载后只改根节点 parent_id、子树随行。
     */
    protected function resolveAppRootMoveIds(Collection $menus, array $ids): array
    {
        if (count($ids) < 2) {
            return $ids;
        }

        $appIds = $menus->pluck('app_id')->unique();
        if ($appIds->count() !== 1 || empty($appIds->first())) {
            return $ids;
        }
        $appId = $appIds->first();

        // 集合内任一节点拥有子节点 → 含目录/父节点（级联勾选或目录移动），不升级
        if (AdminMenu::whereIn('parent_id', $ids)->exists()) {
            return $ids;
        }

        $parentMap = AdminMenu::pluck('parent_id', 'id')->toArray();
        $appMap = AdminMenu::pluck('app_id', 'id')->toArray();

        $rootId = null;
        foreach ($menus as $menu) {
            // 向上遍历祖先链，取与自身 app_id 一致的最外层节点
            $chainRoot = null;
            $current = (int) $menu->parent_id;
            $guard = 0;
            while ($current !== 0 && isset($parentMap[$current]) && $guard < 1000) {
                if (($appMap[$current] ?? null) === $appId) {
                    $chainRoot = $current;
                }
                $current = (int) $parentMap[$current];
                $guard++;
            }

            if ($chainRoot === null) {
                return $ids;
            }
            if ($rootId === null) {
                $rootId = $chainRoot;
            } elseif ($rootId !== $chainRoot) {
                return $ids;
            }
        }

        return [$rootId];
    }

    /**
     * 判断目标父级是否属于待移动菜单集合的子孙节点
     *
     * @param int   $parentId 目标父级 ID
     * @param array $ids      待移动的菜单 ID 集合
     */
    protected function isDescendantOf(int $parentId, array $ids): bool
    {
        $all = AdminMenu::pluck('parent_id', 'id')->toArray();

        $current = $parentId;
        $guard = 0;
        while ($current !== 0 && isset($all[$current]) && $guard < 1000) {
            if (in_array($current, $ids, true)) {
                return true;
            }
            $current = $all[$current];
            $guard++;
        }

        return false;
    }

    /**
     * 获取 HookManager 实例
     *
     * 通过容器获取而非构造函数注入，保持 Service 可被 `new` 直接实例化。
     * 未注册任何钩子回调时，applyFilter 原样返回值，绝对安全。
     */
    protected function hookManager(): HookManager
    {
        return app(HookManager::class);
    }
}
