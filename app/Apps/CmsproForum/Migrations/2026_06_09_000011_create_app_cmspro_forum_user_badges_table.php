<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_user_badges')) {
            return;
        }

        Schema::create('app_cmspro_forum_user_badges', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->unsignedBigInteger('badge_id')->comment('勋章ID');
            $table->timestamp('create_time')->nullable()->comment('授予时间');

            $table->index('user_id', 'idx_user_id');
            $table->index('badge_id', 'idx_badge_id');
            $table->unique(['user_id', 'badge_id'], 'uk_user_badge');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_user_badges` COMMENT '用户勋章表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_user_badges');
    }
};
