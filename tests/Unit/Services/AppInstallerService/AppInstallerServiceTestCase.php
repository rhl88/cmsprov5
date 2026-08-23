<?php

namespace Tests\Unit\Services\AppInstallerService;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * AppInstallerService 测试基类
 *
 * 系统核心表（admin_menu_terminals 等）由 install.sql 创建、不在迁移文件中，
 * SQLite 内存库需手动补建。
 */
abstract class AppInstallerServiceTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSystemTables();
    }

    /**
     * 创建 boot 阶段会被查询的系统核心表
     */
    protected function createSystemTables(): void
    {
        if (!Schema::hasTable('admin_menu_terminals')) {
            Schema::create('admin_menu_terminals', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('type', 20)->unique();
                $table->string('name', 50);
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }
}
