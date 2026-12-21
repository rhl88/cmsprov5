<?php

namespace App\Apps\Versionmgr\Tests;

use App\Apps\Versionmgr\Services\UpgradeService;
use App\Models\AppModel;
use App\Services\AppMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 版本管理应用自身版本前置校验测试。
 *
 * 覆盖场景：
 * 1. 应用存在新版本 → 系统升级被拦截（code 60020），提示先升级应用
 * 2. 应用无新版本 → 放行，流程继续走到系统版本检查环节
 * 3. 市场不可达（checkAppUpdate 返回 null）→ 放行，不因外部依赖故障阻塞升级
 */
class UpgradeServiceSelfCheckTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 清库前安全护栏：必须在 migrate:fresh 之前拦截。
     *
     * RefreshDatabase 的执行顺序为 beforeRefreshingDatabase() → refreshTestDatabase() → migrate:fresh
     * （后者会 DROP 当前连接库的全部表）。框架在 createApplication() 之后、migrate:fresh 之前
     * 调用本方法，此时 config() 已可用。若检测到当前连接并非 sqlite :memory: 内存库
     * （例如被 phpunit --no-configuration 绕过 phpunit.xml 而回退到 .env 的真实库），
     * 立即中止测试，从代码层杜绝清空真实业务库。
     */
    protected function beforeRefreshingDatabase(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            $this->fail(
                "检测到当前数据库连接为 [{$connection} => {$database}]，并非 sqlite :memory: 内存库。"
                . '为防止 RefreshDatabase 的 migrate:fresh 清空真实业务库，已中止测试。'
                . '请改用 `php artisan test` 运行（会加载 code/phpunit.xml 锁定内存库），'
                . '严禁使用 phpunit --no-configuration 绕过配置。'
            );
        }
    }

    protected function afterRefreshingDatabase(): void
    {
        // system_versions 等表由应用自带迁移创建，框架 RefreshDatabase 不覆盖
        Artisan::call('migrate', [
            '--path' => app_path('Apps/Versionmgr/Migrations'),
            '--realpath' => true,
            '--force' => true,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // 清理可能残留的升级任务状态，避免命中「当前有升级任务正在执行」分支
        File::delete(storage_path('app_versionmgr/upgrade_task.json'));
    }

    public function test_self_update_blocks_system_upgrade(): void
    {
        AppModel::create([
            'app_id' => 'versionmgr',
            'name' => '版本管理',
            'version' => '1.1.0',
            'status' => 1,
            'install_time' => '2026-01-01 00:00:00',
        ]);

        $this->mock(AppMarketService::class)->shouldReceive('checkAppUpdate')
            ->once()
            ->with('versionmgr', \Mockery::any())
            ->andReturn(['version' => '1.1.1', 'changelog' => '']);

        $result = app(UpgradeService::class)->startUpgrade('5.1.6');

        $this->assertSame(60020, $result['code'] ?? null);
        $this->assertStringContainsString('升级本应用', $result['message'] ?? '');
        $this->assertStringContainsString('1.1.1', $result['message'] ?? '');
    }

    public function test_self_up_to_date_allows_upgrade_flow(): void
    {
        AppModel::create([
            'app_id' => 'versionmgr',
            'name' => '版本管理',
            'version' => '1.1.1',
            'status' => 1,
            'install_time' => '2026-01-01 00:00:00',
        ]);

        $this->mock(AppMarketService::class)->shouldReceive('checkAppUpdate')
            ->once()
            ->andReturn(null);

        // 无系统版本记录时流程应继续执行到版本检查环节（60003），
        // 而非被应用自身校验拦截（60020）
        $result = app(UpgradeService::class)->startUpgrade('5.1.6');

        $this->assertNotSame(60020, $result['code'] ?? null);
        $this->assertSame(60003, $result['code'] ?? null);
    }

    public function test_market_unreachable_allows_upgrade_flow(): void
    {
        AppModel::create([
            'app_id' => 'versionmgr',
            'name' => '版本管理',
            'version' => '1.1.1',
            'status' => 1,
            'install_time' => '2026-01-01 00:00:00',
        ]);

        // 市场未启用/不可达时 checkAppUpdate 返回 null，等同无更新场景放行
        $this->mock(AppMarketService::class)->shouldReceive('checkAppUpdate')
            ->once()
            ->andReturn(null);

        $result = app(UpgradeService::class)->startUpgrade('5.1.6');

        $this->assertNotSame(60020, $result['code'] ?? null);
    }
}
