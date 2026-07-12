<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_favorites')) {
            return;
        }

        Schema::create('app_cmspro_forum_favorites', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->unsignedBigInteger('topic_id')->comment('帖子ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('user_id', 'idx_user_id');
            $table->index('topic_id', 'idx_topic_id');
            $table->unique(['user_id', 'topic_id'], 'uk_user_topic');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_favorites` COMMENT '收藏表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_favorites');
    }
};
