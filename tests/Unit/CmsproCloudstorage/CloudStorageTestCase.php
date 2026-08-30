<?php

namespace Tests\Unit\CmsproCloudstorage;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 云存储应用测试基类
 *
 * 不使用 RefreshDatabase：系统核心表由 install.sql 创建而非迁移文件，
 * 沿用项目既有约定（参考 CmsproForum 测试基类）在 SQLite 内存库中手工建表。
 */
abstract class CloudStorageTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 生产环境由 ServiceProvider::register 中 require_once 加载
        require_once base_path('app/Apps/CmsproCloudstorage/helpers.php');

        // mergeConfigFrom 由 ServiceProvider 完成，未注册 Provider 时手工合并，
        // 保证 cmspro_cloudstorage_config() / SettingService 的兜底值可用
        config()->set(
            'apps.cmspro.cloudstorage',
            require base_path('app/Apps/CmsproCloudstorage/Config/cloudstorage.php')
        );

        $this->createTables();
    }

    protected function tearDown(): void
    {
        foreach (['app_cmspro_cloudstorage_objects', 'attachments', 'config_items', 'config_groups'] as $table) {
            if (Schema::hasTable($table)) {
                \Illuminate\Support\Facades\DB::table($table)->truncate();
            }
        }

        parent::tearDown();
    }

    protected function createTables(): void
    {
        if (! Schema::hasTable('config_groups')) {
            Schema::create('config_groups', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('app_id', 50)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('group_id');
                $table->string('name', 100);
                $table->string('code', 100);
                $table->text('value')->nullable();
                $table->string('type', 20)->default('text');
                $table->text('options')->nullable();
                $table->string('tips', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['group_id', 'code']);
            });
        }

        if (! Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->string('username', 50);
                $table->string('password', 255);
                $table->string('name', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('admin_permissions')) {
            Schema::create('admin_permissions', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 100);
                $table->string('code', 100)->unique();
                $table->string('app_id', 50)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('admin_user_roles')) {
            Schema::create('admin_user_roles', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('role_id');
                $table->timestamp('create_time')->nullable();
            });
        }

        if (! Schema::hasTable('admin_role_permissions')) {
            Schema::create('admin_role_permissions', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('permission_id');
                $table->timestamp('create_time')->nullable();
            });
        }

        if (! Schema::hasTable('apps')) {
            Schema::create('apps', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->string('app_id', 50)->unique();
                $table->string('name', 100);
                $table->string('version', 20)->default('1.0.0');
                $table->unsignedTinyInteger('status')->default(0);
                $table->json('manifest')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 附件表：字段与系统真实结构保持一致（含 disk / url / hash / category 等）
        if (! Schema::hasTable('attachments')) {
            Schema::create('attachments', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('uploader_type', 20)->default('admin');
                $table->string('ip', 45)->nullable();
                $table->string('channel', 30)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->string('name', 255);
                $table->string('path', 500);
                $table->string('url', 500)->nullable();
                $table->string('mime_type', 100)->nullable();
                $table->string('extension', 20)->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->string('hash', 64)->nullable();
                $table->string('disk', 50)->nullable();
                $table->string('category', 20)->default('file');
                $table->unsignedBigInteger('group_id')->nullable();
                $table->string('app_id', 64)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('attachment_groups')) {
            Schema::create('attachment_groups', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('app_cmspro_cloudstorage_objects')) {
            Schema::create('app_cmspro_cloudstorage_objects', function ($table): void {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('attachment_id')->nullable();
                $table->string('driver', 20)->default('');
                $table->string('category', 20)->default('file');
                $table->string('object_key', 500)->default('');
                $table->unsignedBigInteger('size')->default(0);
                $table->string('mime_type', 100)->default('');
                $table->string('hash', 64)->default('');
                $table->string('app_id', 64)->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->string('error_message', 500)->default('');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    /**
     * 按 manifest.json 同步配置分组
     *
     * 真实安装流程由 AppManagerService 完成分组与配置项的初始化；
     * SettingService 补建配置项时依赖真实 group_id，测试环境需先建好分组。
     */
    protected function syncConfigGroups(): void
    {
        $manifest = json_decode(
            (string) file_get_contents(base_path('app/Apps/CmsproCloudstorage/manifest.json')),
            true
        );

        $order = 0;
        foreach ($manifest['config_groups'] ?? [] as $group) {
            $order += 10;

            \App\Models\ConfigGroup::updateOrCreate(
                ['code' => 'app_cmspro_cloudstorage_' . $group['name']],
                ['name' => $group['title'], 'app_id' => 'cmspro.cloudstorage', 'sort' => $order, 'status' => 1]
            );
        }
    }

    /**
     * 写入本应用配置项
     */
    protected function setSetting(string $key, string $value): void
    {
        \App\Models\ConfigItem::updateOrCreate(
            ['group_id' => 0, 'code' => 'app_cmspro_cloudstorage_' . $key],
            ['name' => $key, 'value' => $value, 'type' => 'text', 'status' => 1, 'sort' => 0]
        );

        \Illuminate\Support\Facades\Cache::forget('cmspro_cloudstorage:settings');
        \Illuminate\Support\Facades\Cache::forget('cmspro_cloudstorage:config:' . $key);
    }
}
