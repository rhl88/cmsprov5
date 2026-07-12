<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_notifications')) {
            return;
        }

        Schema::create('app_boxcode_notifications', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('type', 30)->comment('通知类型：system/review/report/update');
            $table->string('title', 200)->comment('通知标题');
            $table->text('content')->comment('通知内容');
            $table->unsignedBigInteger('user_id')->nullable()->comment('目标用户ID');
            $table->unsignedTinyInteger('is_read')->default(0)->comment('是否已读：0-未读 1-已读');
            $table->unsignedTinyInteger('pinned')->default(0)->comment('是否置顶：0-否 1-是');
            $table->json('dismissed_by_ids')->nullable()->comment('忽略此通知的管理员ID列表（JSON）');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->index('user_id', 'idx_notification_user');
            $table->index('type', 'idx_notification_type');
        });
        DB::statement("ALTER TABLE `app_boxcode_notifications` COMMENT '软件仓库-通知表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_notifications');
    }
};
