<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_nodes')) {
            return;
        }

        Schema::create('app_cmspro_flow_nodes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('流程ID，关联flows表');
            $table->string('node_no', 50)->default('')->comment('节点编号（"0"表示连线，其他为节点标识）');
            $table->unsignedBigInteger('app_id')->default(0)->comment('节点应用ID，关联node_apps表（连线为0）');
            $table->string('app_alias', 50)->default('')->comment('节点应用别名（冗余便于识别）');
            $table->json('form_data')->nullable()->comment('节点表单数据');
            $table->string('input_id', 255)->default('')->comment('输入节点ID（连线用）');
            $table->string('output_id', 255)->default('')->comment('输出节点ID（逗号分隔多个）');
            $table->integer('position_x')->default(0)->comment('画布X坐标');
            $table->integer('position_y')->default(0)->comment('画布Y坐标');
            $table->unsignedTinyInteger('is_code')->default(0)->comment('是否有挂载代码：0-无 1-有');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('flow_id');
            $table->index('node_no');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_nodes` COMMENT '工作流-流程节点与连线表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_nodes');
    }
};
