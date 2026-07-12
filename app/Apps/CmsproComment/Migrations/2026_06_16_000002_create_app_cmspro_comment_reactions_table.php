<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_comment_reactions')) {
            return;
        }

        Schema::create('app_cmspro_comment_reactions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('comment_id')->comment('评论ID');
            $table->unsignedBigInteger('user_id')->nullable()->comment('用户ID，登录用户');
            $table->string('ip', 45)->nullable()->comment('IP地址，匿名用户');
            $table->string('type', 10)->comment('类型：like/dislike');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('comment_id', 'idx_comment');
            $table->index(['user_id', 'comment_id'], 'idx_user_comment');
            $table->index(['ip', 'comment_id'], 'idx_ip_comment');
        });

        DB::statement("ALTER TABLE `app_cmspro_comment_reactions` COMMENT '评论点赞点踩表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_comment_reactions');
    }
};
