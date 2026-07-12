<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_appstore_developers')) {
            return;
        }

        $columns = [
            ['total_earnings', function (Blueprint $table) {
                $table->decimal('total_earnings', 12, 2)->default(0.00)->after('balance')->comment('累计收入');
            }],
            ['total_withdrawn', function (Blueprint $table) {
                $table->decimal('total_withdrawn', 12, 2)->default(0.00)->after('total_earnings')->comment('累计已提现');
            }],
            ['withdraw_account_type', function (Blueprint $table) {
                $table->string('withdraw_account_type', 20)->nullable()->after('total_withdrawn')->comment('收款方式：bank/alipay/wechat');
            }],
            ['withdraw_account_name', function (Blueprint $table) {
                $table->string('withdraw_account_name', 100)->nullable()->after('withdraw_account_type')->comment('收款人姓名');
            }],
            ['withdraw_account_no', function (Blueprint $table) {
                $table->string('withdraw_account_no', 100)->nullable()->after('withdraw_account_name')->comment('收款账号');
            }],
            ['withdraw_bank_name', function (Blueprint $table) {
                $table->string('withdraw_bank_name', 100)->nullable()->after('withdraw_account_no')->comment('开户银行');
            }],
            ['withdraw_bank_branch', function (Blueprint $table) {
                $table->string('withdraw_bank_branch', 200)->nullable()->after('withdraw_bank_name')->comment('开户支行');
            }],
        ];

        foreach ($columns as [$col, $callback]) {
            if (!Schema::hasColumn('app_appstore_developers', $col)) {
                Schema::table('app_appstore_developers', $callback);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_appstore_developers')) {
            return;
        }

        $dropColumns = array_filter(
            ['total_earnings', 'total_withdrawn', 'withdraw_account_type', 'withdraw_account_name', 'withdraw_account_no', 'withdraw_bank_name', 'withdraw_bank_branch'],
            fn($col) => Schema::hasColumn('app_appstore_developers', $col)
        );

        if (!empty($dropColumns)) {
            Schema::table('app_appstore_developers', function (Blueprint $table) use ($dropColumns) {
                $table->dropColumn($dropColumns);
            });
        }
    }
};
