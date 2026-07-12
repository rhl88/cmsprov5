<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_channels')) {
            return;
        }

        Schema::create('app_payment_channels', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 50)->unique()->comment('渠道编码（唯一标识，如alipay/wechat）');
            $table->string('name', 100)->comment('渠道名称');
            $table->string('icon', 255)->nullable()->comment('渠道图标URL');
            $table->json('config_schema')->nullable()->comment('渠道配置Schema（JSON）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_channels` COMMENT '支付-渠道表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_channels');
    }
};
