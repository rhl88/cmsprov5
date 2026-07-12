<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_payment_projects', function (Blueprint $table) {
            $table->decimal('fee_rate', 6, 4)->default(0.0000)->after('rate_limit')->comment('项目费率，0.0060表示0.6%');
            $table->unsignedTinyInteger('fee_type')->default(0)->after('fee_rate')->comment('费率类型：0-比例费率 1-固定费率');
            $table->decimal('fixed_fee', 12, 2)->default(0.00)->after('fee_type')->comment('固定费率金额');
            $table->decimal('total_settlement', 14, 2)->default(0.00)->after('fixed_fee')->comment('累计结算金额');
            $table->decimal('total_withdrawn', 14, 2)->default(0.00)->after('total_settlement')->comment('累计已提现金额');
            $table->decimal('available_balance', 14, 2)->default(0.00)->after('total_withdrawn')->comment('可提现余额');
            $table->string('bank_name', 100)->nullable()->after('available_balance')->comment('收款银行名称');
            $table->string('bank_branch', 200)->nullable()->after('bank_name')->comment('开户支行');
            $table->string('bank_account', 200)->nullable()->after('bank_branch')->comment('银行账号（加密）');
            $table->string('bank_holder', 50)->nullable()->after('bank_account')->comment('持卡人姓名');
        });
    }

    public function down(): void
    {
        Schema::table('app_payment_projects', function (Blueprint $table) {
            $table->dropColumn([
                'fee_rate', 'fee_type', 'fixed_fee',
                'total_settlement', 'total_withdrawn', 'available_balance',
                'bank_name', 'bank_branch', 'bank_account', 'bank_holder',
            ]);
        });
    }
};
