<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_appstore_earnings')) {
            return;
        }

        Schema::create('app_appstore_earnings', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('developer_id')->comment('开发者ID');
            $table->unsignedBigInteger('purchase_id')->comment('购买记录ID');
            $table->string('app_id', 64)->comment('应用标识');
            $table->string('app_name', 100)->comment('应用名称');
            $table->decimal('total_amount', 10, 2)->comment('订单总金额');
            $table->decimal('platform_rate', 5, 2)->comment('平台分成比例（%）');
            $table->decimal('platform_fee', 10, 2)->comment('平台分成金额');
            $table->decimal('developer_income', 10, 2)->comment('开发者收入');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('developer_id', 'idx_developer_id');
            $table->index('purchase_id', 'idx_purchase_id');
            $table->index('app_id', 'idx_app_id');
        });

        DB::statement("ALTER TABLE `app_appstore_earnings` COMMENT '应用市场-收入明细表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_appstore_earnings');
    }
};
