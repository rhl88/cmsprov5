<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_onlinepay_refunds', function (Blueprint $table) {
            $table->string('review_remark', 500)->nullable()->after('channel_error_msg');
        });
    }

    public function down(): void
    {
        Schema::table('app_onlinepay_refunds', function (Blueprint $table) {
            $table->dropColumn('review_remark');
        });
    }
};
