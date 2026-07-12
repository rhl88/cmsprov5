<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_likes')) {
            return;
        }

        Schema::create('app_cmspro_forum_likes', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->unsignedBigInteger('likeable_id')->comment('目标ID');
            $table->string('likeable_type', 30)->comment('目标类型：topic/reply');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('user_id', 'idx_user_id');
            $table->index(['likeable_id', 'likeable_type'], 'idx_likeable');
            $table->unique(['user_id', 'likeable_id', 'likeable_type'], 'uk_user_likeable');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_likes` COMMENT '点赞表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_likes');
    }
};
