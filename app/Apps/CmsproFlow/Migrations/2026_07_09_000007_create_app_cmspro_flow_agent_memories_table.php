<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_memories')) {
            return;
        }

        Schema::create('app_cmspro_flow_agent_memories', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('session_id', 64)->default('')->comment('会话标识（同一会话共享记忆）');
            $table->unsignedBigInteger('user_id')->default(0)->comment('归属用户ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('关联工作流ID，0=独立');
            $table->unsignedBigInteger('run_id')->default(0)->comment('产生该记忆的运行ID，0=未关联');
            $table->string('role', 20)->default('user')->comment('消息角色：user / assistant');
            $table->longText('content')->nullable()->comment('消息内容');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('session_id');
            $table->index('user_id');
            $table->index(['session_id', 'id'], 'idx_session_id_order');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_agent_memories` COMMENT '工作流-Agent会话记忆表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agent_memories');
    }
};
