<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 主站注册的从站应用
        if (!Schema::hasTable('app_cmspro_usercenter_master_apps')) {
            Schema::create('app_cmspro_usercenter_master_apps', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('app_id', 64)->comment('从站应用标识（UUID）');
                $table->text('app_secret')->comment('从站应用密钥（Crypt加密存储）');
                $table->string('app_name', 100)->comment('从站站点名称');
                $table->string('site_url', 500)->comment('从站站点地址');
                $table->string('callback_url', 500)->comment('OAuth回调地址');
                $table->string('sync_callback_url', 500)->nullable()->comment('数据同步回调地址');
                $table->string('allowed_scopes', 255)->default('user,points,finance')->comment('允许的授权范围');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
                $table->timestamp('last_sync_at')->nullable()->comment('最后同步时间');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->unique('app_id');
                $table->index('status');
            });

            DB::statement("ALTER TABLE `app_cmspro_usercenter_master_apps` COMMENT '用户中心-从站应用表'");
        }

        // 同步日志
        if (!Schema::hasTable('app_cmspro_usercenter_sync_logs')) {
            Schema::create('app_cmspro_usercenter_sync_logs', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('direction', 10)->comment('同步方向：push-推送/pull-拉取');
                $table->string('target_url', 500)->comment('目标地址');
                $table->string('data_type', 30)->comment('数据类型：user/points_account/points_transaction等');
                $table->string('data_id', 64)->nullable()->comment('数据主键标识');
                $table->longText('payload')->nullable()->comment('推送/拉取的数据内容（JSON）');
                $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待处理 1-成功 2-失败');
                $table->unsignedInteger('retry_count')->default(0)->comment('重试次数');
                $table->text('error_message')->nullable()->comment('错误信息');
                $table->timestamp('create_time')->nullable()->comment('创建时间');

                $table->index('direction');
                $table->index('data_type');
                $table->index('status');
                $table->index('create_time');
            });

            DB::statement("ALTER TABLE `app_cmspro_usercenter_sync_logs` COMMENT '用户中心-同步日志表'");
        }

        // 增量同步标记
        if (!Schema::hasTable('app_cmspro_usercenter_sync_records')) {
            Schema::create('app_cmspro_usercenter_sync_records', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('slave_app_id', 64)->comment('从站应用标识');
                $table->string('data_type', 30)->comment('数据类型');
                $table->unsignedBigInteger('last_sync_id')->default(0)->comment('最后同步的数据ID');
                $table->timestamp('last_sync_at')->nullable()->comment('最后同步时间');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->unique(['slave_app_id', 'data_type']);
            });

            DB::statement("ALTER TABLE `app_cmspro_usercenter_sync_records` COMMENT '用户中心-增量同步标记表'");
        }

        // 为 users 表添加主站用户ID字段（从站模式使用）
        if (!Schema::hasColumn('users', 'usercenter_master_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('usercenter_master_id')->nullable()->after('group_id')->comment('主站用户ID，用户中心同步标识');
                $table->index('usercenter_master_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'usercenter_master_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('usercenter_master_id');
            });
        }
        Schema::dropIfExists('app_cmspro_usercenter_sync_records');
        Schema::dropIfExists('app_cmspro_usercenter_sync_logs');
        Schema::dropIfExists('app_cmspro_usercenter_master_apps');
    }
};
