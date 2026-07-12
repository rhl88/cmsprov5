<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_reports')) {
            return;
        }

        Schema::create('app_cmspro_forum_reports', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('举报用户ID');
            $table->unsignedBigInteger('reportable_id')->comment('举报目标ID');
            $table->string('reportable_type', 30)->comment('目标类型：topic/reply');
            $table->string('reason', 30)->comment('举报原因');
            $table->text('description')->nullable()->comment('详细描述');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待处理 1-已处理 2-已驳回');
            $table->unsignedBigInteger('handler_id')->nullable()->comment('处理人ID');
            $table->string('handle_result', 255)->nullable()->comment('处理结果');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['reportable_id', 'reportable_type'], 'idx_reportable');
            $table->index('status', 'idx_status');
            $table->index('handler_id', 'idx_handler_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_reports` COMMENT '举报表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_reports');
    }
};
