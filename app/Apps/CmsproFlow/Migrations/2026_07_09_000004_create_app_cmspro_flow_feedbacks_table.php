<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_feedbacks')) {
            return;
        }

        Schema::create('app_cmspro_flow_feedbacks', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('反馈用户ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('被评价的工作流ID');
            $table->unsignedBigInteger('template_id')->default(0)->comment('工作流来源模板ID，0=非模板生成');
            $table->tinyInteger('rating')->default(0)->comment('评分：1-好用 -1-不好用');
            $table->string('comment', 500)->nullable()->comment('反馈说明');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['flow_id', 'user_id'], 'uk_flow_user');
            $table->index('template_id');
            $table->index('rating');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_feedbacks` COMMENT '工作流-执行反馈评分'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_feedbacks');
    }
};
