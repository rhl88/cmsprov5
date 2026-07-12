<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payclient_config')) {
            return;
        }

        Schema::create('app_payclient_config', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('config_key', 50)->unique()->comment('配置键');
            $table->text('config_value')->comment('配置值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_payclient_config` COMMENT '支付客户端-配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payclient_config');
    }
};
