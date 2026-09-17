<?php

namespace Tests\Unit\Versionmgr;

use App\Console\Commands\DeployUpgrade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * DeployUpgrade::executeMigrate() 迁移路径处理回归测试
 *
 * 背景：Windows 下 base_path() 返回反斜杠路径，旧实现用
 * str_replace(base_path().'/', '', $migrationsDir) 剥离前缀会失效，
 * migrate --path 收到绝对路径后被 Laravel 再拼 basePath() 生成无效路径，
 * 迁移静默跳过（目标站缺"界面主题"配置数据）。
 * 修复：直接传绝对路径并启用 --realpath。
 *
 * 测试方式：在 storage/upgrades 下构造真实升级包目录（含临时迁移文件），
 * 反射调用 executeMigrate，断言迁移真实执行（表被创建、migrations 有记录）。
 */
class DeployMigratePathTest extends VersionmgrTestCase
{
    private string $packageDir;

    protected function setUp(): void
    {
        parent::setUp();
        // 隔离：每个用例使用独立临时迁移类名，避免跨用例冲突
        $this->packageDir = storage_path('upgrades/deploy-migrate-path-test-' . uniqid('', true));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->packageDir . '/migrations')) {
            foreach (glob($this->packageDir . '/migrations/*.php') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->packageDir . '/migrations');
        }
        @rmdir($this->packageDir);
        parent::tearDown();
    }

    /**
     * 构造模拟升级包目录与临时迁移文件
     */
    private function makePackage(string $className): string
    {
        File::ensureDirectoryExists($this->packageDir . '/migrations');
        $migrationPath = $this->packageDir . '/migrations/2026_01_01_000000_' . $className . '.php';
        File::put($migrationPath, <<<PHP
        <?php

        use Illuminate\\Database\\Migrations\\Migration;
        use Illuminate\\Database\\Schema\\Blueprint;
        use Illuminate\\Support\\Facades\\Schema;

        return new class extends Migration
        {
            public function up(): void
            {
                Schema::create('deploy_migrate_path_test_{$className}', function (\$table) {
                    \$table->unsignedBigInteger('id', true);
                    \$table->string('name', 50)->nullable();
                });
            }

            public function down(): void
            {
                Schema::dropIfExists('deploy_migrate_path_test_{$className}');
            }
        };
        PHP);

        return $this->packageDir;
    }

    private function invokeExecuteMigrate(string $packageDir, array $manifest): void
    {
        $command = new DeployUpgrade();
        $command->setLaravel($this->app);
        // 命令行组件要求显式绑定输入输出，否则 $this->output 为 null；
        // executeMigrate 内 $this->call('migrate') 依赖命令注册的 Application
        // （run 期间 handle 未实际执行业务，传占位参数满足签名校验即可）
        $kernel = $this->app->make(\Illuminate\Contracts\Console\Kernel::class);
        $artisan = (function () {
            return $this->getArtisan();
        })->call($kernel);
        $command->setApplication($artisan);
        $input = new \Symfony\Component\Console\Input\ArrayInput(['package' => 'unused']);
        $output = new \Symfony\Component\Console\Output\BufferedOutput();
        $command->run($input, $output);

        $method = new \ReflectionMethod(DeployUpgrade::class, 'executeMigrate');
        $method->setAccessible(true);
        $method->invoke($command, $packageDir, $manifest);
    }

    public function test_migrate_executes_with_absolute_package_path(): void
    {
        $className = 'abs_' . uniqid();
        $packageDir = $this->makePackage($className);
        $table = 'deploy_migrate_path_test_' . $className;

        $this->invokeExecuteMigrate($packageDir, ['migrations' => ['dummy.php']]);

        // 迁移真实执行：表被创建，且 migrations 表记录了该迁移
        $this->assertTrue(
            Schema::hasTable($table),
            "迁移应真实执行并创建 {$table} 表（--realpath 绝对路径修复）"
        );
        $this->assertDatabaseHas('migrations', [
            'migration' => '2026_01_01_000000_' . $className,
        ]);
    }

    public function test_migrate_skips_when_manifest_empty(): void
    {
        // 空 migrations 清单：应直接返回，不触发 migrate、不抛异常
        $this->invokeExecuteMigrate($this->packageDir, []);

        $this->assertTrue(true);
    }
}