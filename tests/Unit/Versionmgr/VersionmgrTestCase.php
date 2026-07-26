<?php

namespace Tests\Unit\Versionmgr;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Versionmgr 测试基类，负责创建系统核心表结构
 */
abstract class VersionmgrTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSystemTables();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * 创建系统核心表（兼容 SQLite 内存数据库）
     */
    protected function createSystemTables(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('username', 50)->unique();
                $table->string('email', 100)->nullable()->unique();
                $table->string('phone', 20)->nullable();
                $table->string('password', 255)->default('');
                $table->string('nickname', 50)->nullable();
                $table->string('avatar', 255)->nullable();
                $table->unsignedTinyInteger('gender')->default(0);
                $table->date('birthday')->nullable();
                $table->string('signature', 255)->nullable();
                $table->unsignedBigInteger('group_id')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('email_verified_at')->nullable();
                $table->timestamp('phone_verified_at')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 45)->nullable();
                $table->unsignedInteger('login_count')->default(0);
                $table->string('remember_token', 100)->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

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

        if (!Schema::hasTable('app_versionmgr_system_version')) {
            Schema::create('app_versionmgr_system_version', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('version', 20);
                $table->string('build', 20)->default('');
                $table->text('changelog')->nullable();
                $table->string('upgrade_type', 50)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->string('backup_path', 500)->nullable();
                $table->unsignedTinyInteger('upgrade_result')->default(1);
                $table->text('error_message')->nullable();
                $table->json('detail')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }
}
