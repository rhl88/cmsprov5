<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_notify_templates')) {
            return;
        }

        Schema::create('app_payment_notify_templates', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('type', 30)->comment('模板类型：payment/refund/order_closed');
            $table->string('name', 100)->comment('模板名称');
            $table->json('content')->comment('模板内容（JSON，支持变量占位符）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_notify_templates` COMMENT '支付-通知模板表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_notify_templates');
    }
};
