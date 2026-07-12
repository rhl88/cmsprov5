<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_reconciliation_diffs')) {
            return;
        }

        Schema::create('app_payment_reconciliation_diffs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('reconciliation_id')->index('idx_recon_diff_reconciliation')->comment('对账批次ID，关联app_payment_reconciliations表');
            $table->unsignedBigInteger('detail_id')->index('idx_recon_diff_detail')->comment('对账明细ID，关联app_payment_reconciliation_details表');
            $table->unsignedTinyInteger('type')->comment('差异类型：0-金额不一致 1-本地有渠道无 2-渠道有本地无');
            $table->decimal('local_amount', 12, 2)->comment('本地记录金额');
            $table->decimal('channel_amount', 12, 2)->nullable()->comment('渠道记录金额');
            $table->string('handle_result', 255)->nullable()->comment('处理结果');
            $table->unsignedBigInteger('handler_id')->nullable()->comment('处理人ID');
            $table->timestamp('handled_at')->nullable()->comment('处理时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
        });
        DB::statement("ALTER TABLE `app_payment_reconciliation_diffs` COMMENT '支付-对账差异表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_reconciliation_diffs');
    }
};
