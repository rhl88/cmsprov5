<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 异动消息表 - 存储盘中个股异动消息
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_alerts')) {
            return;
        }

        Schema::create('app_cmspro_aistock_alerts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('stock_code', 10)->comment('股票代码');
            $table->string('stock_name', 50)->default('')->comment('股票名称');
            $table->unsignedTinyInteger('alert_type')->default(1)->comment('异动类型：1-大涨 2-大跌 3-放量 4-利好消息 5-利空消息 6-概念异动');
            $table->string('title', 200)->default('')->comment('异动标题');
            $table->text('content')->nullable()->comment('异动详情');
            $table->unsignedTinyInteger('alert_level')->default(1)->comment('提示级别：1-普通 2-重要 3-紧急');
            $table->unsignedTinyInteger('is_read')->default(0)->comment('是否已读：0-未读 1-已读');
            $table->timestamp('alert_time')->useCurrent()->comment('异动发生时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('stock_code', 'idx_stock_code');
            $table->index('alert_type', 'idx_alert_type');
            $table->index('alert_time', 'idx_alert_time');
            $table->index('is_read', 'idx_is_read');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_alerts` COMMENT 'AI选股-异动消息表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_alerts');
    }
};
