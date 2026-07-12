<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_onlinepay_orders')) {
            return;
        }

        if (Schema::hasColumn('app_onlinepay_orders', 'type')) {
            return;
        }

        Schema::table('app_onlinepay_orders', function (Blueprint $table) {
            $table->string('type', 30)->default('payment')->after('user_type')->comment('订单类型：payment-支付 recharge-充值');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_onlinepay_orders')) {
            return;
        }

        if (!Schema::hasColumn('app_onlinepay_orders', 'type')) {
            return;
        }

        Schema::table('app_onlinepay_orders', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
