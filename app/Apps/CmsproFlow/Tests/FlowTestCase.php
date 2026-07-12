<?php

namespace App\Apps\CmsproFlow\Tests;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 工作流应用测试基类
 *
 * 参照 ForumTestCase 约定：系统核心表由 install.sql 创建、不在迁移文件中，
 * SQLite 内存库需手动补建。此处只创建工作流单元测试所需的最小表集合：
 * boot 阶段查询的 admin_menu_terminals + 快照服务涉及的 4 张流程表。
 */
abstract class FlowTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSystemTables();
        $this->createFlowTables();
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

    /**
     * 创建工作流相关表（对齐迁移文件的最终结构）
     */
    protected function createFlowTables(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_flows')) {
            Schema::create('app_cmspro_flow_flows', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedTinyInteger('type')->default(2);
                $table->unsignedTinyInteger('run_mode')->default(0);
                $table->unsignedBigInteger('user_id')->default(0);
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->string('name', 100);
                $table->unsignedTinyInteger('status')->default(1);
                $table->unsignedTinyInteger('debug')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_cmspro_flow_node_apps')) {
            Schema::create('app_cmspro_flow_node_apps', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('class_id')->default(0);
                $table->string('name', 100);
                $table->string('alias', 50);
                $table->string('icon', 100)->nullable();
                $table->json('config')->nullable();
                $table->string('port_type', 10)->default('all');
                $table->json('handler')->nullable();
                $table->string('local_handler', 100)->default('');
                $table->unsignedTinyInteger('status')->default(1);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_cmspro_flow_nodes')) {
            Schema::create('app_cmspro_flow_nodes', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('flow_id')->default(0);
                $table->string('node_no', 50)->default('');
                $table->unsignedBigInteger('app_id')->default(0);
                $table->string('app_alias', 50)->default('');
                $table->json('form_data')->nullable();
                $table->string('input_id', 255)->default('');
                $table->string('output_id', 255)->default('');
                $table->integer('position_x')->default(0);
                $table->integer('position_y')->default(0);
                $table->unsignedTinyInteger('is_code')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_cmspro_flow_codes')) {
            Schema::create('app_cmspro_flow_codes', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('flow_id')->default(0);
                $table->unsignedBigInteger('node_id')->default(0);
                $table->string('type', 10)->default('node');
                $table->string('input_id', 255)->default('');
                $table->string('output_id', 255)->default('');
                $table->longText('content')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }
}
