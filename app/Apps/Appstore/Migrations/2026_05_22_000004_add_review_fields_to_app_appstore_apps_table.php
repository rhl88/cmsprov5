<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        $this->addColumn('app_appstore_apps', 'review_status', function () {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->string('review_status', 20)->default('approved')->after('is_featured')->comment('审核状态：pending/approved/rejected');
            });
        });

        $this->addColumn('app_appstore_apps', 'review_note', function () {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->text('review_note')->nullable()->after('review_status')->comment('审核备注');
            });
        });

        $this->addColumn('app_appstore_apps', 'reviewer_id', function () {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->unsignedBigInteger('reviewer_id')->nullable()->after('review_note')->comment('审核人ID');
            });
        });

        $this->addColumn('app_appstore_apps', 'review_time', function () {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->timestamp('review_time')->nullable()->after('reviewer_id')->comment('审核时间');
            });
        });

        $this->addColumn('app_appstore_apps', 'developer_id', function () {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->unsignedBigInteger('developer_id')->nullable()->after('review_time')->comment('开发者ID，关联app_appstore_developers表');
            });
        });

        $this->ensureIndex('app_appstore_apps', 'app_appstore_apps_review_status_index', function () {
            DB::statement("ALTER TABLE `app_appstore_apps` ADD INDEX `app_appstore_apps_review_status_index` (`review_status`)");
        });

        $this->ensureIndex('app_appstore_apps', 'app_appstore_apps_developer_id_index', function () {
            DB::statement("ALTER TABLE `app_appstore_apps` ADD INDEX `app_appstore_apps_developer_id_index` (`developer_id`)");
        });

        if (Schema::hasColumn('app_appstore_apps', 'price')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
            if ($col && str_contains($col->Type, 'decimal')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` VARCHAR(50) NOT NULL DEFAULT 'free' COMMENT '价格'");
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        $this->dropIndex('app_appstore_apps', 'app_appstore_apps_review_status_index');
        $this->dropIndex('app_appstore_apps', 'app_appstore_apps_developer_id_index');

        $columns = ['review_status', 'review_note', 'reviewer_id', 'review_time', 'developer_id'];
        $existing = array_filter($columns, fn($col) => Schema::hasColumn('app_appstore_apps', $col));
        if (!empty($existing)) {
            Schema::table('app_appstore_apps', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }

        if (Schema::hasColumn('app_appstore_apps', 'price')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
            if ($col && str_contains($col->Type, 'decimal')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` VARCHAR(20) NOT NULL DEFAULT 'free'");
            }
        }
    }

    protected function addColumn(string $table, string $column, callable $callback): void
    {
        if (!Schema::hasColumn($table, $column)) {
            $callback();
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
