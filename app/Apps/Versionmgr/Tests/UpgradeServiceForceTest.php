<?php

namespace App\Apps\Versionmgr\Tests;

use App\Apps\Versionmgr\Services\UpgradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 强制升级（force）参数测试。
 *
 * 覆盖场景：
 * 1. 残留 running 状态任务文件（升级异常中断）时，默认升级被拦截（code 60013）
 * 2. force=true 时跳过活跃任务检查，强制清除残留锁与卡死的任务文件后继续升级流程
 */
class UpgradeServiceForceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 清库前安全护栏：必须在 migrate:fresh 之前拦截。
     *
     * 与 UpgradeServiceSelfCheckTest 保持一致：检测到当前连接并非
     * sqlite :memory: 内存库时立即中止，杜绝清空真实业务库。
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

        // 清理可能残留的升级任务状态
        File::delete(storage_path('app_versionmgr/upgrade_task.json'));
    }

    /**
     * 写入一份卡死在 running 状态的残留任务文件，模拟升级异常中断场景
     */
    protected function seedStuckTask(): void
    {
        $taskDir = storage_path('app_versionmgr');
        if (!File::isDirectory($taskDir)) {
            File::makeDirectory($taskDir, 0755, true);
        }

        File::put($taskDir . '/upgrade_task.json', json_encode([
            'task_id' => 'upgrade_20260101_000000',
            'from_version' => '5.0.1',
            'target_version' => '5.1.0',
            'upgrade_path' => [['from' => '5.0.1', 'to' => '5.1.0']],
            'current_step_index' => 0,
            'completed_steps' => [],
            'remaining_steps' => ['5.1.0'],
            'status' => 'running',
            'error_message' => null,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function test_stuck_task_blocks_upgrade_by_default(): void
    {
        $this->seedStuckTask();

        $result = app(UpgradeService::class)->startUpgrade('5.1.6');

        $this->assertSame(60013, $result['code'] ?? null);
        $this->assertStringContainsString('当前有升级任务正在执行', $result['message'] ?? '');
        // 默认模式下任务文件保留，等待管理员选择
        $this->assertTrue(File::exists(storage_path('app_versionmgr/upgrade_task.json')));
    }

    public function test_force_upgrade_bypasses_stuck_task(): void
    {
        $this->seedStuckTask();

        $result = app(UpgradeService::class)->startUpgrade('5.1.6', true);

        // 不再被 60013 拦截；无系统版本记录时流程推进到版本检查环节（60003）
        $this->assertNotSame(60013, $result['code'] ?? null);
        $this->assertSame(60003, $result['code'] ?? null);
        // 卡死的任务文件已被强制清除
        $this->assertFalse(File::exists(storage_path('app_versionmgr/upgrade_task.json')));
        // 残留锁已被强制清除，可重新获取
        $lock = Cache::lock('system_upgrade', 3600);
        $this->assertTrue($lock->get());
        $lock->release();
    }
}
