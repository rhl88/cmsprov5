<?php

namespace App\Apps\Appstore;

use App\Apps\Appstore\Models\MarketCategory;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultCategories();
        $this->seedDefaultConfigs();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();

        if (version_compare($fromVersion, '1.1.0', '<')) {
            $this->runV110Migrations();
        }

        if (version_compare($fromVersion, '1.2.0', '<')) {
            $this->runV120Migrations();
        }

        if (version_compare($fromVersion, '1.3.0', '<')) {
            $this->runV130Migrations();
        }
    }

    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('应用迁移执行失败', [
                        'app' => 'appstore',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('Appstore迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedDefaultCategories(): void
    {
        if (!Schema::hasTable('app_appstore_categories')) {
            return;
        }

        $categories = [
            ['name' => '内容管理', 'code' => 'content', 'icon' => 'fa fa-file-text', 'sort' => 1, 'status' => 1],
            ['name' => '电商营销', 'code' => 'ecommerce', 'icon' => 'fa fa-shopping-cart', 'sort' => 2, 'status' => 1],
            ['name' => '社交互动', 'code' => 'social', 'icon' => 'fa fa-comments', 'sort' => 3, 'status' => 1],
            ['name' => '工具插件', 'code' => 'tool', 'icon' => 'fa fa-wrench', 'sort' => 4, 'status' => 1],
            ['name' => '界面美化', 'code' => 'theme', 'icon' => 'fa fa-paint-brush', 'sort' => 5, 'status' => 1],
            ['name' => '系统增强', 'code' => 'system', 'icon' => 'fa fa-cogs', 'sort' => 6, 'status' => 1],
        ];

        foreach ($categories as $cat) {
            if (!MarketCategory::where('code', $cat['code'])->exists()) {
                MarketCategory::create($cat);
            }
        }
    }

    protected function seedDefaultConfigs(): void
    {
        if (!Schema::hasTable('config_groups') || !Schema::hasTable('config_items')) {
            return;
        }

        $groupCode = 'app_appstore_appstore';
        $group = ConfigGroup::updateOrCreate(
            ['code' => $groupCode],
            ['name' => '应用市场', 'app_id' => 'appstore', 'sort' => 0, 'status' => 1]
        );

        $configs = [
            [
                'code' => 'app_appstore_default_platform_rate',
                'name' => '平台默认分成比例',
                'description' => '平台从应用销售额中抽取的分成比例（%），应用级可单独覆盖',
                'type' => 'number',
                'value' => '30',
            ],
            [
                'code' => 'app_appstore_min_withdraw_amount',
                'name' => '最低提现金额',
                'description' => '开发者申请提现的最低金额（元）',
                'type' => 'number',
                'value' => '100',
            ],
            [
                'code' => 'app_appstore_site_key',
                'name' => '站点标识密钥',
                'description' => '用于标识站点身份，购买记录恢复依赖此密钥',
                'type' => 'text',
                'value' => '',
            ],
        ];

        foreach ($configs as $index => $config) {
            ConfigItem::updateOrCreate(
                ['code' => $config['code'], 'group_id' => $group->id],
                [
                    'name' => $config['name'],
                    'type' => $config['type'],
                    'value' => $config['value'],
                    'tips' => $config['description'],
                    'sort' => $index,
                    'status' => 1,
                ]
            );
        }
    }

    protected function runV110Migrations(): void
    {
        if (!Schema::hasColumn('app_appstore_apps', 'review_status')) {
            Schema::table('app_appstore_apps', function ($table) {
                $table->string('review_status', 20)->default('approved')->after('is_featured');
                $table->text('review_note')->nullable()->after('review_status');
                $table->unsignedBigInteger('reviewer_id')->nullable()->after('review_note');
                $table->timestamp('review_time')->nullable()->after('reviewer_id');
                $table->unsignedBigInteger('developer_id')->nullable()->after('review_time');

                $table->index('review_status');
                $table->index('developer_id');
            });
        }

        if (!Schema::hasTable('app_appstore_developers')) {
            Schema::create('app_appstore_developers', function ($table) {
                $table->bigIncrements('id');
                $table->string('username', 50)->unique();
                $table->string('email', 100)->unique();
                $table->string('password');
                $table->string('real_name', 50)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('company', 100)->nullable();
                $table->string('url', 255)->nullable();
                $table->string('avatar', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->decimal('balance', 12, 2)->default(0);
                $table->timestamp('last_login_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();

                $table->index('status');
            });
        }
    }

    protected function runV120Migrations(): void
    {
        $this->fixAppsTableV120();
        $this->fixVersionsTableV120();
    }

    protected function fixAppsTableV120(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        if (Schema::hasColumn('app_appstore_apps', 'price')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
            if ($col && str_contains($col->Type, 'decimal')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` VARCHAR(50) NOT NULL DEFAULT '0'");
            }
        }

        if (Schema::hasColumn('app_appstore_apps', 'rating')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'rating'");
            if ($col && str_contains($col->Type, 'decimal')) {
                if (preg_match('/decimal\((\d+),(\d+)\)/', $col->Type, $m)) {
                    $precision = (int) $m[1];
                    if ($precision < 3) {
                        DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `rating` DECIMAL(3,1) NULL");
                    }
                }
            }
        }

        $this->ensureIndex('app_appstore_apps', 'app_appstore_apps_is_featured_index', function () {
            DB::statement("ALTER TABLE `app_appstore_apps` ADD INDEX `app_appstore_apps_is_featured_index` (`is_featured`)");
        });
    }

    protected function fixVersionsTableV120(): void
    {
        if (!Schema::hasTable('app_appstore_versions')) {
            return;
        }

        if (Schema::hasColumn('app_appstore_versions', 'package_sig')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_versions` WHERE Field = 'package_sig'");
            if ($col && preg_match('/varchar\((\d+)\)/', $col->Type, $m)) {
                $length = (int) $m[1];
                if ($length < 255) {
                    DB::statement("ALTER TABLE `app_appstore_versions` MODIFY COLUMN `package_sig` VARCHAR(255) NULL");
                }
            }
        }

        $this->ensureIndex('app_appstore_versions', 'app_appstore_versions_app_id_version_unique', function () {
            $duplicates = DB::table('app_appstore_versions')
                ->select('app_id', 'version', DB::raw('COUNT(*) as cnt'))
                ->groupBy('app_id', 'version')
                ->having('cnt', '>', 1)
                ->get();

            if ($duplicates->isEmpty()) {
                DB::statement("ALTER TABLE `app_appstore_versions` ADD UNIQUE INDEX `app_appstore_versions_app_id_version_unique` (`app_id`, `version`)");
            }
        });
    }

    protected function runV130Migrations(): void
    {
        if (!Schema::hasTable('app_appstore_developers')) {
            return;
        }

        if (!Schema::hasColumn('app_appstore_developers', 'url')) {
            Schema::table('app_appstore_developers', function ($table) {
                $table->string('url', 255)->nullable()->after('company');
            });
        }
    }

    protected function ensureIndex(string $table, string $indexName, callable $callback): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->pluck('Key_name')
            ->contains($indexName);

        if (!$exists) {
            $callback();
        }
    }
}
