<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_stats')) {
            return;
        }

        Schema::create('app_cmspro_forum_stats', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->date('stat_date')->unique('uk_stat_date')->comment('统计日期');
            $table->integer('topic_count')->default(0)->comment('当日新帖数');
            $table->integer('reply_count')->default(0)->comment('当日回复数');
            $table->integer('active_user_count')->default(0)->comment('活跃用户数');
            $table->integer('new_user_count')->default(0)->comment('新注册用户数');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_stats` COMMENT '论坛统计表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_stats');
    }
};
