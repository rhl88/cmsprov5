<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_channel_configs')) {
            return;
        }

        Schema::create('app_payment_channel_configs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('channel_id')->index('idx_channel_config_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->string('env', 20)->default('default')->comment('环境标识：default-默认（唯一）');
            $table->text('config')->comment('渠道配置（加密存储）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_channel_configs` COMMENT '支付-渠道配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_channel_configs');
    }
};
