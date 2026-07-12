<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_tasks')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_tasks', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->comment('家长ID');
            $table->string('name', 100)->comment('任务名称');
            $table->text('description')->nullable()->comment('任务描述');
            $table->unsignedBigInteger('category_id')->nullable()->comment('分类ID');
            $table->string('image_url', 500)->nullable()->comment('任务图片');
            $table->string('cycle_type', 30)->comment('周期类型：once/daily/daily_multi/weekly/monthly');
            $table->json('cycle_details')->nullable()->comment('周期详情');
            $table->unsignedInteger('base_duration')->nullable()->comment('基础时长（分钟）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-停用 1-启用');
            $table->json('visible_students')->nullable()->comment('可见学生ID列表');
            $table->unsignedTinyInteger('limit_enabled')->default(0)->comment('是否限制领取次数：0-否 1-是');
            $table->unsignedInteger('max_claim_count')->default(0)->comment('最大领取次数');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('parent_id', 'idx_parent_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_tasks` COMMENT '家庭任务表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_tasks');
    }
};
