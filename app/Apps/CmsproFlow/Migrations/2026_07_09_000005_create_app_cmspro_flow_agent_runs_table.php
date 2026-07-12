<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }

        Schema::create('app_cmspro_flow_agent_runs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('关联工作流ID，0=独立目标运行');
            $table->unsignedBigInteger('user_id')->default(0)->comment('发起用户ID');
            $table->text('goal')->nullable()->comment('运行目标（用户任务描述）');
            $table->text('system_prompt')->nullable()->comment('系统提示词');
            $table->string('model', 100)->default('')->comment('使用的模型');
            $table->json('tools')->nullable()->comment('工具白名单（空=全部）');
            $table->unsignedTinyInteger('status')->default(2)->comment('状态：0-失败 1-成功 2-运行中 3-达到步数上限');
            $table->longText('final_output')->nullable()->comment('最终答案');
            $table->text('error')->nullable()->comment('错误信息');
            $table->unsignedInteger('steps_count')->default(0)->comment('实际步数');
            $table->unsignedInteger('max_steps')->default(10)->comment('步数护栏上限');
            $table->unsignedInteger('prompt_tokens')->default(0)->comment('提示 token 累计');
            $table->unsignedInteger('completion_tokens')->default(0)->comment('生成 token 累计');
            $table->unsignedInteger('total_tokens')->default(0)->comment('总 token 累计');
            $table->timestamp('start_at')->nullable()->comment('开始时间');
            $table->timestamp('end_at')->nullable()->comment('结束时间');
            $table->unsignedInteger('duration')->default(0)->comment('耗时（毫秒）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('flow_id');
            $table->index('user_id');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_agent_runs` COMMENT '工作流-Agent运行记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agent_runs');
    }
};
