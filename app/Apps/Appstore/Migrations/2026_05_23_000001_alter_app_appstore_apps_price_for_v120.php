<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->fixAppsTable();
        $this->fixVersionsTable();
    }

    public function down(): void
    {
        if (Schema::hasTable('app_appstore_apps')) {
            if (Schema::hasColumn('app_appstore_apps', 'price')) {
                $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
                if ($col && !str_contains($col->Type, 'decimal')) {
                    DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
                }
            }
            if (Schema::hasColumn('app_appstore_apps', 'rating')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `rating` DECIMAL(3,1) NOT NULL DEFAULT 0.0");
            }
            $this->dropIndex('app_appstore_apps', 'app_appstore_apps_is_featured_index');
        }

        if (Schema::hasTable('app_appstore_versions')) {
            if (Schema::hasColumn('app_appstore_versions', 'package_sig')) {
                DB::statement("ALTER TABLE `app_appstore_versions` MODIFY COLUMN `package_sig` VARCHAR(32) NULL");
            }
            $this->dropIndex('app_appstore_versions', 'app_appstore_versions_app_id_version_unique');
        }
    }

    protected function fixAppsTable(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        if (Schema::hasColumn('app_appstore_apps', 'price')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
            if ($col && str_contains($col->Type, 'decimal')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` VARCHAR(50) NOT NULL DEFAULT 'free' COMMENT '价格'");
            }
        }

        if (Schema::hasColumn('app_appstore_apps', 'rating')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'rating'");
            if ($col && str_contains($col->Type, 'decimal')) {
                if (preg_match('/decimal\((\d+),(\d+)\)/', $col->Type, $m)) {
                    $precision = (int) $m[1];
                    if ($precision < 3) {
                        DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `rating` DECIMAL(3,1) NULL COMMENT '评分（0.0-5.0）'");
                    }
                }
            }
        }

        $this->ensureIndex('app_appstore_apps', 'app_appstore_apps_is_featured_index', function () {
            DB::statement("ALTER TABLE `app_appstore_apps` ADD INDEX `app_appstore_apps_is_featured_index` (`is_featured`)");
        });
    }

    protected function fixVersionsTable(): void
    {
        if (!Schema::hasTable('app_appstore_versions')) {
            return;
        }

        if (Schema::hasColumn('app_appstore_versions', 'package_sig')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_versions` WHERE Field = 'package_sig'");
            if ($col && preg_match('/varchar\((\d+)\)/', $col->Type, $m)) {
                $length = (int) $m[1];
                if ($length < 255) {
                    DB::statement("ALTER TABLE `app_appstore_versions` MODIFY COLUMN `package_sig` VARCHAR(255) NULL COMMENT '安装包签名（SHA256）'");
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

    protected function ensureIndex(string $table, string $indexName, callable $callback): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->pluck('Key_name')
            ->contains($indexName);

        if (!$exists) {
            $callback();
        }
    }

    protected function dropIndex(string $table, string $indexName): void
    {
        $exists = collect(DB::select("SHOW INDEX FROM `{$table}`"))
            ->pluck('Key_name')
            ->contains($indexName);

        if ($exists) {
            DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
        }
    }
};
