<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_codes')) {
            return;
        }

        Schema::create('app_cmspro_flow_codes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('流程ID');
            $table->unsignedBigInteger('node_id')->default(0)->comment('关联节点ID');
            $table->string('type', 10)->default('node')->comment('代码类型：node-节点 line-连线');
            $table->string('input_id', 255)->default('')->comment('输入ID（连线用）');
            $table->string('output_id', 255)->default('')->comment('输出ID（连线用）');
            $table->longText('content')->nullable()->comment('代码内容（base64编码）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('flow_id');
            $table->index('node_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_codes` COMMENT '工作流-节点/连线挂载代码表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_codes');
    }
};
