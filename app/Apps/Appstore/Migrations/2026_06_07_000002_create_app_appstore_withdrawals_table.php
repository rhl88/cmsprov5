<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_appstore_withdrawals')) {
            return;
        }

        Schema::create('app_appstore_withdrawals', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('developer_id')->comment('开发者ID');
            $table->decimal('amount', 12, 2)->comment('提现金额');
            $table->string('account_type', 20)->comment('收款方式：bank/alipay/wechat');
            $table->string('account_name', 100)->comment('收款人姓名');
            $table->string('account_no', 100)->comment('收款账号');
            $table->string('bank_name', 100)->nullable()->comment('开户银行');
            $table->string('bank_branch', 200)->nullable()->comment('开户支行');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待审核 1-已通过 2-已拒绝 3-已转账');
            $table->unsignedBigInteger('reviewer_id')->nullable()->comment('审核人ID');
            $table->timestamp('review_time')->nullable()->comment('审核时间');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->string('transfer_no', 128)->nullable()->comment('转账凭证号');
            $table->timestamp('transfer_time')->nullable()->comment('转账完成时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('developer_id', 'idx_developer_id');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_appstore_withdrawals` COMMENT '应用市场-提现记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_appstore_withdrawals');
    }
};
