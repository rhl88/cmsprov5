<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_reconciliations')) {
            return;
        }

        Schema::create('app_payment_reconciliations', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('batch_no', 64)->unique()->comment('批次号（唯一标识）');
            $table->unsignedBigInteger('project_id')->index('idx_reconciliation_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('channel_id')->index('idx_reconciliation_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->date('reconcile_date')->index('idx_reconciliation_date')->comment('对账日期');
            $table->integer('total_count')->default(0)->comment('总交易笔数');
            $table->integer('match_count')->default(0)->comment('匹配笔数');
            $table->integer('diff_count')->default(0)->comment('差异笔数');
            $table->decimal('total_amount', 12, 2)->default(0)->comment('总交易金额');
            $table->decimal('match_amount', 12, 2)->default(0)->comment('匹配金额');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-对账中 1-已完成 2-异常');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_reconciliations` COMMENT '支付-对账批次表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_reconciliations');
    }
};
