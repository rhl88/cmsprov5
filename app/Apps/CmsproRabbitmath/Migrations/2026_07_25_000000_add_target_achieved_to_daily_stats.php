<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_rabbitmath_daily_stats', function (Blueprint $table) {
            $table->unsignedTinyInteger('target_achieved')->default(0)->comment('今日喂食目标是否达成 0未达成 1已达成')->after('bonus_claimed');
            $table->timestamp('target_achieved_at')->nullable()->comment('目标达成时间')->after('target_achieved');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_rabbitmath_daily_stats', function (Blueprint $table) {
            $table->dropColumn(['target_achieved', 'target_achieved_at']);
        });
    }
};
