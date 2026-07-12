<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_appeals')) {
            return;
        }

        Schema::create('app_boxcode_appeals', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('penalty_id')->comment('处罚ID，关联app_boxcode_penalty_actions表');
            $table->unsignedBigInteger('user_id')->comment('申诉用户ID');
            $table->text('reason')->comment('申诉原因');
            $table->string('status', 20)->default('pending')->comment('状态：pending/approved/rejected');
            $table->text('review_note')->nullable()->comment('审核备注');
            $table->unsignedBigInteger('reviewer_id')->nullable()->comment('审核人ID');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('penalty_id', 'idx_appeal_penalty');
            $table->index('user_id', 'idx_appeal_user');
        });
        DB::statement("ALTER TABLE `app_boxcode_appeals` COMMENT '软件仓库-申诉表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_appeals');
    }
};
