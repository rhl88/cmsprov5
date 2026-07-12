<?php

namespace Tests\Unit\CmsproUsercenter;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 用户中心测试基类，负责创建相关表结构
 * 兼容 SQLite 内存数据库
 */
abstract class UsercenterTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createAllTables();
    }

    protected function tearDown(): void
    {
        $this->cleanUsercenterData();
        parent::tearDown();
    }

    /**
     * 创建所有表（系统核心表 + 用户中心应用表）
     */
    protected function createAllTables(): void
    {
        $this->createSystemTables();
        $this->createUsercenterTables();
    }

    /**
     * 清理用户中心相关表数据
     */
    protected function cleanUsercenterData(): void
    {
        $tables = [
            'app_cmspro_usercenter_sync_records',
            'app_cmspro_usercenter_sync_logs',
            'app_cmspro_usercenter_master_apps',
            'config_items',
            'config_groups',
            'admin_users',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    }

    /**
     * 创建系统核心表（兼容 SQLite 内存数据库）
     */
    protected function createSystemTables(): void
    {
        // 后台管理员表
        if (!Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('username', 50);
                $table->string('password', 255);
                $table->string('name', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('avatar', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->unsignedInteger('login_count')->default(0);
                $table->timestamp('password_changed_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 配置分组表
        if (!Schema::hasTable('config_groups')) {
            Schema::create('config_groups', function ($table) {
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

        // 配置项表
        if (!Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table) {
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

        // 应用表（ServiceProvider boot 时可能查询）
        if (!Schema::hasTable('apps')) {
            Schema::create('apps', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('app_id', 50)->unique();
                $table->string('name', 100);
                $table->string('description', 255)->nullable();
                $table->string('version', 20)->default('1.0.0');
                $table->string('author', 100)->nullable();
                $table->string('icon', 255)->nullable();
                $table->string('path', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedTinyInteger('is_system')->default(0);
                $table->json('manifest')->nullable();
                $table->timestamp('install_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    /**
     * 创建用户中心应用表（兼容 SQLite 内存数据库）
     */
    protected function createUsercenterTables(): void
    {
        // 从站应用表
        if (!Schema::hasTable('app_cmspro_usercenter_master_apps')) {
            Schema::create('app_cmspro_usercenter_master_apps', function ($table) {
                $table->bigIncrements('id');
                $table->string('app_id', 64);
                $table->string('app_secret', 255);
                $table->string('app_name', 100);
                $table->string('site_url', 500);
                $table->string('callback_url', 500);
                $table->string('sync_callback_url', 500)->nullable();
                $table->string('allowed_scopes', 255)->default('user,points,finance');
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('last_sync_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique('app_id');
            });
        }

        // 同步日志表
        if (!Schema::hasTable('app_cmspro_usercenter_sync_logs')) {
            Schema::create('app_cmspro_usercenter_sync_logs', function ($table) {
                $table->bigIncrements('id');
                $table->string('direction', 10);
                $table->string('target_url', 500);
                $table->string('data_type', 30);
                $table->string('data_id', 64)->nullable();
                $table->longText('payload')->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedInteger('retry_count')->default(0);
                $table->text('error_message')->nullable();
                $table->timestamp('create_time')->nullable();
            });
        }

        // 增量同步标记表
        if (!Schema::hasTable('app_cmspro_usercenter_sync_records')) {
            Schema::create('app_cmspro_usercenter_sync_records', function ($table) {
                $table->bigIncrements('id');
                $table->string('slave_app_id', 64);
                $table->string('data_type', 30);
                $table->unsignedBigInteger('last_sync_id')->default(0);
                $table->timestamp('last_sync_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['slave_app_id', 'data_type']);
            });
        }
    }

    /**
     * 创建测试管理员
     */
    protected function createAdmin(array $overrides = []): \App\Models\AdminUser
    {
        return \App\Models\AdminUser::create(array_merge([
            'username' => 'testadmin' . uniqid(),
            'password' => bcrypt('password'),
            'name' => '测试管理员',
            'status' => 1,
        ], $overrides));
    }

    /**
     * 创建测试从站应用
     */
    protected function createMasterApp(array $overrides = []): array
    {
        $plainSecret = \App\Apps\CmsproUsercenter\Models\MasterApp::generateAppSecret();

        $app = \App\Apps\CmsproUsercenter\Models\MasterApp::create(array_merge([
            'app_id' => \App\Apps\CmsproUsercenter\Models\MasterApp::generateAppId(),
            'app_secret' => encrypt($plainSecret),
            'app_name' => '测试从站' . uniqid(),
            'site_url' => 'https://slave.test.com',
            'callback_url' => 'https://slave.test.com/usercenter/callback',
            'sync_callback_url' => 'https://slave.test.com/usercenter/sync',
            'allowed_scopes' => 'user,points,finance',
            'status' => 1,
        ], $overrides));

        return ['app' => $app, 'plain_secret' => $plainSecret];
    }
}
