<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_payclient_orders')) {
            return;
        }

        if (Schema::hasColumn('app_payclient_orders', 'currency_type_id')) {
            return;
        }

        Schema::table('app_payclient_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('currency_type_id')->nullable()->index()->after('user_id')->comment('充值目标资金类型ID');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_payclient_orders')) {
            return;
        }

        if (!Schema::hasColumn('app_payclient_orders', 'currency_type_id')) {
            return;
        }

        Schema::table('app_payclient_orders', function (Blueprint $table) {
            $table->dropColumn('currency_type_id');
        });
    }
};
