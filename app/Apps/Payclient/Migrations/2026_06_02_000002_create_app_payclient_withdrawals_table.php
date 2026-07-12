<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payclient_withdrawals')) {
            return;
        }

        Schema::create('app_payclient_withdrawals', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('withdrawal_no', 32)->unique()->comment('提现单号');
            $table->decimal('amount', 12, 2)->comment('申请提现金额');
            $table->decimal('fee_amount', 12, 2)->default(0.00)->comment('提现手续费');
            $table->decimal('real_amount', 12, 2)->comment('实际到账金额');
            $table->unsignedTinyInteger('status')->default(0)->index()->comment('状态：0-待审核 1-审核通过 2-已打款 3-已拒绝');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_payclient_withdrawals` COMMENT '支付客户端-提现记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payclient_withdrawals');
    }
};
