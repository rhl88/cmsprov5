<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_reconciliation_details')) {
            return;
        }

        Schema::create('app_payment_reconciliation_details', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('reconciliation_id')->index('idx_recon_detail_reconciliation')->comment('对账批次ID，关联app_payment_reconciliations表');
            $table->string('order_no', 64)->index('idx_recon_detail_order')->comment('订单号');
            $table->decimal('local_amount', 12, 2)->comment('本地记录金额');
            $table->decimal('channel_amount', 12, 2)->nullable()->comment('渠道记录金额');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待核对 1-匹配 2-差异');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
        });
        DB::statement("ALTER TABLE `app_payment_reconciliation_details` COMMENT '支付-对账明细表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_reconciliation_details');
    }
};
