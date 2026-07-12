<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_comment_comments')) {
            return;
        }

        Schema::create('app_cmspro_comment_comments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('target_type', 100)->comment('目标类型，如Content、Topic等');
            $table->unsignedBigInteger('target_id')->comment('目标ID');
            $table->unsignedBigInteger('user_id')->nullable()->comment('评论者用户ID，匿名评论时为空');
            $table->string('nickname', 50)->nullable()->comment('昵称，匿名评论时使用');
            $table->string('email', 100)->nullable()->comment('邮箱，匿名评论时使用');
            $table->string('website', 200)->nullable()->comment('网址，匿名评论时使用');
            $table->text('content')->comment('评论内容');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('父评论ID，0为顶级评论');
            $table->unsignedBigInteger('reply_to_user_id')->nullable()->comment('回复目标用户ID');
            $table->unsignedInteger('like_count')->default(0)->comment('点赞数');
            $table->unsignedInteger('dislike_count')->default(0)->comment('点踩数');
            $table->unsignedInteger('reply_count')->default(0)->comment('回复数');
            $table->string('ip', 45)->nullable()->comment('IP地址');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待审核 1-已通过 2-已拒绝 3-已隐藏');
            $table->unsignedTinyInteger('is_top')->default(0)->comment('是否置顶：0-否 1-是');
            $table->unsignedTinyInteger('is_pinned')->default(0)->comment('是否精选：0-否 1-是');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['target_type', 'target_id'], 'idx_target');
            $table->index('user_id', 'idx_user');
            $table->index('parent_id', 'idx_parent');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_comment_comments` COMMENT '评论表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_comment_comments');
    }
};
