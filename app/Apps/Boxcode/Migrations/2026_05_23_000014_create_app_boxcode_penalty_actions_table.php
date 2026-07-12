<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_penalty_actions')) {
            return;
        }

        Schema::create('app_boxcode_penalty_actions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('被处罚用户ID');
            $table->unsignedTinyInteger('level')->comment('处罚等级：1-警告 2-禁言 3-封禁');
            $table->string('reason', 500)->comment('处罚原因');
            $table->string('action', 30)->comment('处罚动作：warn/mute/ban');
            $table->unsignedBigInteger('report_id')->nullable()->comment('关联举报ID');
            $table->timestamp('expires_at')->nullable()->comment('处罚过期时间，NULL表示永久');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->index('user_id', 'idx_penalty_user');
        });
        DB::statement("ALTER TABLE `app_boxcode_penalty_actions` COMMENT '软件仓库-处罚记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_penalty_actions');
    }
};
