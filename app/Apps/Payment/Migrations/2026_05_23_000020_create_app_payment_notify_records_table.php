<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_notify_records')) {
            return;
        }

        Schema::create('app_payment_notify_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('type', 30)->comment('通知类型：pay/refund/close');
            $table->unsignedBigInteger('project_id')->index('idx_notify_project')->comment('项目ID，关联app_payment_projects表');
            $table->string('order_no', 64)->nullable()->index('idx_notify_order')->comment('订单号');
            $table->string('url', 500)->comment('通知地址');
            $table->json('content')->nullable()->comment('通知内容（JSON）');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待发送 1-已发送 2-发送失败 3-已确认');
            $table->integer('retry_count')->default(0)->comment('已重试次数');
            $table->integer('max_retry')->default(5)->comment('最大重试次数');
            $table->timestamp('next_retry_at')->nullable()->comment('下次重试时间');
            $table->text('response')->nullable()->comment('响应内容');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index(['status', 'next_retry_at'], 'idx_notify_status_retry');
        });
        DB::statement("ALTER TABLE `app_payment_notify_records` COMMENT '支付-通知记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_notify_records');
    }
};
