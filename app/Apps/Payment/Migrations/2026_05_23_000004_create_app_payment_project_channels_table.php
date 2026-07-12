<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_project_channels')) {
            return;
        }

        Schema::create('app_payment_project_channels', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->index('idx_project_channel_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('channel_id')->index('idx_project_channel_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->text('config')->nullable()->comment('项目级渠道配置（加密存储）');
            $table->decimal('rate', 8, 4)->default(0)->comment('手续费率');
            $table->decimal('daily_limit', 12, 2)->default(0)->comment('日交易限额');
            $table->decimal('single_min', 12, 2)->default(0)->comment('单笔最小金额');
            $table->decimal('single_max', 12, 2)->default(0)->comment('单笔最大金额');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_project_channels` COMMENT '支付-项目渠道关联表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_project_channels');
    }
};
