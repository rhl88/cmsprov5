<?php

namespace Tests\Feature\Services\AppInstallerService;

use App\Enums\AppStatus;
use App\Enums\Status;
use App\Models\AdminMenu;
use App\Models\AppModel;
use App\Services\AppInstallerService;
use App\Services\AppMarketService;
use App\Services\HookManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 复现「升级安装后删除旧菜单，再次升级仍新建而不是更新」的缺陷。
 *
 * 前提事实：
 * - Friendlink 的 manifest 未给菜单声明 code，code 由 slugifyPath 兜底生成；
 *   兜底 code 的匹配条件包含 parent_id（见 upsertMenuByCode 的 $hasManifestCode 分支）。
 * - 老框架安装器创建的菜单 code=NULL，且不一定持久化挂载位置（_parent_menu_ids）。
 *
 * 时序：
 * 1. 老环境：code=NULL 的菜单挂在某个系统目录下，app 记录 manifest 无挂载信息
 * 2. 第一次升级：override=null→0，与老菜单真实 parent_id 不符 → 新建一套在顶级；
 *    prune 的 whereNotIn 删不掉 code=NULL 的老套 → 重复
 * 3. 用户删除老菜单，再次升级：现存套在顶级 parent_id=0，override 仍 0 → 命中更新（正常）
 * 4. 用户把菜单移动到目录下（或重装时选择了挂载），再升级：override 仍 0，
 *    现存套 parent_id=目录ID → 匹配失败 → 又新建一套；
 *    新旧两套 code 相同，prune 的 whereNotIn 同样删不掉 → 重复固化
 */
class LegacyMenuRecreationReproTest extends TestCase
{
    use RefreshDatabase;

    private AppInstallerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $hookManager = $this->createMock(HookManager::class);
        $marketService = $this->createMock(AppMarketService::class);
        $this->service = new AppInstallerService($hookManager, $marketService);
    }

    /**
     * Friendlink 当前 manifest 的菜单声明（未声明 code，与真实 manifest.json 一致）。
     */
    private function friendlinkMenus(): array
    {
        return [
            [
                'title' => '友情链接',
                'icon' => 'fa fa-link',
                'path' => '/admin/friendlink',
                'order' => 88,
                'children' => [
                    ['title' => '链接管理', 'icon' => 'fa fa-globe', 'path' => '/admin/friendlink/links', 'order' => 1],
                    ['title' => '分组管理', 'icon' => 'fa fa-folder', 'path' => '/admin/friendlink/groups', 'order' => 2],
                    ['title' => '应用设置', 'icon' => 'fa fa-cog', 'path' => '/admin/friendlink/settings', 'order' => 3],
                ],
            ],
        ];
    }

    /**
     * 构造升级入参的 AppModel（manifest 为持久化的应用记录 manifest）。
     */
    private function makeApp(array $manifest): AppModel
    {
        $app = new AppModel();
        $app->app_id = 'friendlink';
        $app->status = AppStatus::ENABLED;
        $app->manifest = $manifest;

        return $app;
    }

    private function callUpdateMenus(AppModel $app): array
    {
        $newManifest = ['id' => 'friendlink', 'version' => '1.0.6', 'menus' => $this->friendlinkMenus()];

        $method = new \ReflectionMethod($this->service, 'updateMenus');
        $method->setAccessible(true);

        return $method->invoke($this->service, $app, $newManifest);
    }

    /**
     * 创建一个系统目录菜单（非应用菜单），模拟用户环境中的挂载目标（如 id=34 的「内容管理」）。
     */
    private function createSystemDirectory(): AdminMenu
    {
        return AdminMenu::create([
            'parent_id' => 0,
            'name' => '内容管理',
            'icon' => 'fa fa-folder',
            'path' => '/admin/content',
            'type' => 1,
            'visible' => 1,
            'status' => 1,
            'sort' => 10,
            'terminal_type' => 'admin',
        ]);
    }

    /**
     * 模拟老框架安装产生的菜单：code=NULL，挂在系统目录下。
     *
     * @return AdminMenu 老的目录菜单
     */
    private function seedLegacyMenus(int $systemDirId): AdminMenu
    {
        $dir = AdminMenu::create([
            'parent_id' => $systemDirId,
            'name' => '友情链接',
            'icon' => 'fa fa-link',
            'path' => '/admin/friendlink',
            'type' => 1,
            'visible' => 1,
            'status' => 1,
            'sort' => 88,
            'terminal_type' => 'admin',
            'app_id' => 'friendlink',
            // code 不设置 → null（老框架安装器从不写 code）
        ]);

        foreach ([
            ['链接管理', '/admin/friendlink/links', 1],
            ['分组管理', '/admin/friendlink/groups', 2],
            ['应用设置', '/admin/friendlink/settings', 3],
        ] as [$name, $path, $order]) {
            AdminMenu::create([
                'parent_id' => $dir->id,
                'name' => $name,
                'icon' => 'fa fa-file',
                'path' => $path,
                'type' => 2,
                'visible' => 1,
                'status' => 1,
                'sort' => $order,
                'terminal_type' => 'admin',
                'app_id' => 'friendlink',
            ]);
        }

        return $dir;
    }

    private function directoryCount(): int
    {
        return AdminMenu::where('app_id', 'friendlink')
            ->where('terminal_type', 'admin')
            ->where('path', '/admin/friendlink')
            ->count();
    }

    public function test_step1_legacy_upgrade_creates_duplicate_set(): void
    {
        $systemDir = $this->createSystemDirectory();
        $legacyDir = $this->seedLegacyMenus($systemDir->id);

        // 老环境 app 记录：manifest 无 _parent_menu_ids / _parent_menu_id（老安装器不持久化挂载位置）
        $app = $this->makeApp(['id' => 'friendlink', 'version' => '1.0.0', 'menus' => $this->friendlinkMenus()]);

        $changes = $this->callUpdateMenus($app);

        // 升级走「新建」而不是「更新」
        $this->assertNotEmpty($changes['admin']['added'], '第一次升级应新建一套菜单');
        $this->assertSame([], $changes['admin']['updated'], '不应命中任何已有菜单');

        // 新建套挂在顶级 parent_id=0，而不是老菜单所在的系统目录下
        $newDir = AdminMenu::where('app_id', 'friendlink')
            ->where('path', '/admin/friendlink')
            ->where('parent_id', 0)
            ->first();
        $this->assertNotNull($newDir, '新建的目录菜单应挂在顶级 parent_id=0');
        $this->assertSame('admin_friendlink', $newDir->code);

        // 老的 code=NULL 套仍在 → 重复
        $this->assertSame(2, $this->directoryCount(), '老的 code=NULL 菜单未被 prune 清理，应出现重复');
    }

    public function test_step2_after_deleting_legacy_menus_repeat_upgrade_updates(): void
    {
        $systemDir = $this->createSystemDirectory();
        $this->seedLegacyMenus($systemDir->id);

        $app = $this->makeApp(['id' => 'friendlink', 'version' => '1.0.0', 'menus' => $this->friendlinkMenus()]);

        // 第一次升级（新建一套在顶级）
        $this->callUpdateMenus($app);

        // 模拟 executeUpgrade 的持久化结果：新老挂载信息都不存在 → 存入空数组
        $app->manifest = ['id' => 'friendlink', 'version' => '1.0.6', 'menus' => $this->friendlinkMenus(), '_parent_menu_ids' => []];

        // 用户手动删除老的 code=NULL 菜单
        AdminMenu::where('app_id', 'friendlink')->whereNull('code')->delete();

        // 第二次升级：现存套在顶级 parent_id=0，override 仍为 0 → 命中
        // （属性完全一致时动作为 unchanged，有差异时为 updated，均不会新建）
        $dirIdBefore = AdminMenu::where('app_id', 'friendlink')->where('path', '/admin/friendlink')->first()->id;
        $changes = $this->callUpdateMenus($app);

        $this->assertSame([], $changes['admin']['added'], '删除老菜单后再次升级不应新建');
        $dirAfter = AdminMenu::where('app_id', 'friendlink')->where('path', '/admin/friendlink')->first();
        $this->assertSame($dirIdBefore, $dirAfter->id, '应命中现存菜单并保留 ID');
        $this->assertSame(1, $this->directoryCount());
    }

    public function test_step3_moved_menu_then_upgrade_recreates_set(): void
    {
        $systemDir = $this->createSystemDirectory();
        $this->seedLegacyMenus($systemDir->id);

        $app = $this->makeApp(['id' => 'friendlink', 'version' => '1.0.0', 'menus' => $this->friendlinkMenus()]);
        $this->callUpdateMenus($app);

        $app->manifest = ['id' => 'friendlink', 'version' => '1.0.6', 'menus' => $this->friendlinkMenus(), '_parent_menu_ids' => []];
        AdminMenu::where('app_id', 'friendlink')->whereNull('code')->delete();

        // 用户在菜单管理中把「友情链接」移动到系统目录下（真实挂载位置），但
        // 升级链路没有任何途径把这个位置写回 manifest（_parent_menu_ids 仍为 []）
        $keptDir = AdminMenu::where('app_id', 'friendlink')->where('path', '/admin/friendlink')->first();
        $keptDir->update(['parent_id' => $systemDir->id]);
        AdminMenu::where('parent_id', $keptDir->id)->update(['parent_id' => $keptDir->id]); // 子菜单不变，仅示意

        // 第三次升级：override=0，现存套 parent_id=系统目录 ID → 匹配失败 → 又新建
        $changes = $this->callUpdateMenus($app);

        $this->assertNotEmpty($changes['admin']['added'], '现存菜单真实挂载位置与 override 不一致时，升级会再次新建');
        $this->assertSame(2, $this->directoryCount(), '新旧两套 code 相同，prune 的 whereNotIn 删不掉任何一套 → 重复固化');
    }

    public function test_control_mount_override_matching_actual_parent_updates(): void
    {
        // 对照组：override 与现存菜单真实 parent_id 一致时，升级正常更新
        $systemDir = $this->createSystemDirectory();
        $this->seedLegacyMenus($systemDir->id);

        // 应用记录持久化了挂载位置 admin=系统目录（正常安装流程会写入）
        $app = $this->makeApp([
            'id' => 'friendlink', 'version' => '1.0.0', 'menus' => $this->friendlinkMenus(),
            '_parent_menu_ids' => ['admin' => $systemDir->id], '_parent_menu_id' => $systemDir->id,
        ]);

        $changes = $this->callUpdateMenus($app);

        $this->assertSame([], $changes['admin']['added'], 'override 与真实挂载位置一致时应命中更新');
        $this->assertNotEmpty($changes['admin']['updated'], 'path 兜底应命中老菜单并回写 code');
        $this->assertSame(1, $this->directoryCount(), '不应产生重复');

        // 老菜单被更新而非重建：ID 保留
        $dir = AdminMenu::where('app_id', 'friendlink')->where('path', '/admin/friendlink')->first();
        $this->assertSame($systemDir->id, $dir->parent_id);
        $this->assertSame('admin_friendlink', $dir->code, 'path 兜底命中后应回写 code');
    }
}
