<?php

namespace Tests\Unit\Services\AppInstallerService;

use App\Services\AppInstallerService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * 迁移已应用启发式判断测试
 *
 * isMigrationAlreadyApplied() 用于 syncExistingMigrations() 预检：
 * 对「存量结构已存在但 migrations 表无记录」的迁移补登记，避免 Artisan 重复执行建表报错。
 *
 * 关键回归点：修改列定义（->change()）的迁移不能用「列存在」判断是否已应用——
 * 列存在不代表定义已变更（如 varchar(10) → varchar(20) 扩容），
 * 误判会把改列迁移登记为已执行并跳过，导致部署后表结构不更新（线上 1406 根因）。
 */
class IsMigrationAlreadyAppliedTest extends AppInstallerServiceTestCase
{
    protected AppInstallerService $service;

    /** @var array<int,string> 本用例创建的临时迁移文件，tearDown 统一清理 */
    protected array $tempFiles = [];

    protected string $dummyTable = 'app_test_isapplied_dummy';

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AppInstallerService::class);

        Schema::dropIfExists($this->dummyTable);
        Schema::create($this->dummyTable, function ($table) {
            $table->id();
            $table->string('name', 10);
        });
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                File::delete($file);
            }
        }
        Schema::dropIfExists($this->dummyTable);
        parent::tearDown();
    }

    public function test_change_column_migration_returns_false_even_when_column_exists(): void
    {
        // 列 name 已存在（旧 varchar(10)），但扩容迁移尚未执行——不能误判为已应用
        $file = $this->writeMigrationFile(<<<'PHP'
        <?php
        use Illuminate\Database\Migrations\Migration;
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends Migration
        {
            public function up(): void
            {
                if (! Schema::hasTable('app_test_isapplied_dummy')
                    || ! Schema::hasColumn('app_test_isapplied_dummy', 'name')) {
                    return;
                }

                Schema::table('app_test_isapplied_dummy', function (Blueprint $table): void {
                    $table->string('name', 20)->change();
                });
            }
        };
        PHP);

        $this->assertFalse($this->invokeIsApplied($file));
    }

    public function test_change_column_migration_returns_false_when_table_missing(): void
    {
        Schema::dropIfExists($this->dummyTable);

        $file = $this->writeMigrationFile(<<<'PHP'
        <?php
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends \Illuminate\Database\Migrations\Migration
        {
            public function up(): void
            {
                Schema::table('app_test_isapplied_dummy', function (Blueprint $table): void {
                    $table->string('name', 20)->change();
                });
            }
        };
        PHP);

        $this->assertFalse($this->invokeIsApplied($file));
    }

    public function test_create_table_migration_returns_true_when_table_exists(): void
    {
        $file = $this->writeMigrationFile(<<<'PHP'
        <?php
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends \Illuminate\Database\Migrations\Migration
        {
            public function up(): void
            {
                Schema::create('app_test_isapplied_dummy', function (Blueprint $table): void {
                    $table->id();
                });
            }
        };
        PHP);

        // 表已存在说明建表迁移已应用，需补登记避免 Artisan 重复建表报错
        $this->assertTrue($this->invokeIsApplied($file));
    }

    public function test_create_table_migration_returns_false_when_table_missing(): void
    {
        Schema::dropIfExists($this->dummyTable);

        $file = $this->writeMigrationFile(<<<'PHP'
        <?php
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends \Illuminate\Database\Migrations\Migration
        {
            public function up(): void
            {
                Schema::create('app_test_isapplied_dummy', function (Blueprint $table): void {
                    $table->id();
                });
            }
        };
        PHP);

        // 表不存在说明未应用，交给 Artisan 真正执行
        $this->assertFalse($this->invokeIsApplied($file));
    }

    public function test_add_column_migration_returns_true_when_column_exists(): void
    {
        Schema::table($this->dummyTable, function ($table) {
            $table->string('extra_col')->nullable();
        });

        $file = $this->writeMigrationFile(<<<'PHP'
        <?php
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends \Illuminate\Database\Migrations\Migration
        {
            public function up(): void
            {
                Schema::table('app_test_isapplied_dummy', function (Blueprint $table): void {
                    $table->string('extra_col')->nullable();
                });
            }
        };
        PHP);

        // 加列迁移：目标列已存在说明已应用，补登记
        $this->assertTrue($this->invokeIsApplied($file));
    }

    public function test_add_column_migration_returns_false_when_column_missing(): void
    {
        $file = $this->writeMigrationFile(<<<'PHP'
        <?php
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends \Illuminate\Database\Migrations\Migration
        {
            public function up(): void
            {
                Schema::table('app_test_isapplied_dummy', function (Blueprint $table): void {
                    $table->string('extra_col')->nullable();
                });
            }
        };
        PHP);

        // 加列迁移：目标列不存在说明未应用，交给 Artisan 真正执行
        $this->assertFalse($this->invokeIsApplied($file));
    }

    /**
     * 写入临时迁移文件并登记到 tearDown 清理清单
     */
    protected function writeMigrationFile(string $content): string
    {
        $file = sys_get_temp_dir().'/isapplied_test_'.uniqid().'.php';
        File::put($file, $content);
        $this->tempFiles[] = $file;

        return $file;
    }

    protected function invokeIsApplied(string $file): bool
    {
        $method = new \ReflectionMethod($this->service, 'isMigrationAlreadyApplied');

        return $method->invoke($this->service, $file);
    }
}
