<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_onlinepay_transfers')) {
            return;
        }

        Schema::create('app_onlinepay_transfers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('transfer_no', 64)->unique()->comment('系统转账单号');
            $table->string('out_batch_no', 64)->unique()->comment('商户批次单号');
            $table->string('out_detail_no', 64)->unique()->comment('商户明细单号');
            $table->string('appid', 64)->comment('应用ID');
            $table->string('openid', 128)->index()->comment('收款用户openid');
            $table->decimal('amount', 12, 2)->comment('转账金额');
            $table->string('transfer_remark', 255)->comment('转账备注');
            $table->string('user_name', 64)->nullable()->comment('收款用户姓名');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待处理 1-转账中 2-成功 3-失败');
            $table->string('channel_batch_id', 64)->nullable()->comment('微信批次单号');
            $table->string('channel_detail_id', 64)->nullable()->comment('微信明细单号');
            $table->string('fail_reason', 255)->nullable()->comment('失败原因');
            $table->timestamp('success_time')->nullable()->comment('成功时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
            $table->index('create_time');
        });

        DB::statement("ALTER TABLE `app_onlinepay_transfers` COMMENT '在线支付-转账记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_onlinepay_transfers');
    }
};