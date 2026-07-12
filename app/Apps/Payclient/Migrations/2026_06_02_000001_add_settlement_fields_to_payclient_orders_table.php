<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_payclient_orders', function (Blueprint $table) {
            $table->decimal('fee_amount', 12, 2)->default(0.00)->after('real_amount')->comment('手续费金额');
            $table->decimal('settlement_amount', 12, 2)->default(0.00)->after('fee_amount')->comment('实际入账金额');
        });
    }

    public function down(): void
    {
        Schema::table('app_payclient_orders', function (Blueprint $table) {
            $table->dropColumn(['fee_amount', 'settlement_amount']);
        });
    }
};
