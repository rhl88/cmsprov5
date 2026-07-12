<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_models')) {
            return;
        }

        Schema::create('app_cmspro_flow_models', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('所属用户ID：0=后台系统模型(全员可用)，>0=用户自配模型(仅本人可用)');
            $table->string('name', 100)->comment('显示名称');
            $table->string('provider', 20)->default('openai')->comment('提供商：openai/deepseek/custom');
            $table->text('api_key')->nullable()->comment('API密钥（加密存储）');
            $table->string('api_base', 500)->nullable()->comment('API基础URL（OpenAI 兼容，无需含 /chat/completions）');
            $table->string('model', 100)->comment('模型标识');
            $table->unsignedInteger('max_tokens')->default(4096)->comment('最大Token数');
            $table->decimal('temperature', 3, 2)->default(0.70)->comment('创造性参数（0.00~9.99）');
            $table->unsignedTinyInteger('is_default')->default(0)->comment('是否默认：0-否 1-是（系统模型与用户模型各自独立的默认）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-启用 0-禁用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id');
            $table->index('status');
            $table->index('is_default');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_models` COMMENT '工作流-AI模型配置表(系统模型+用户自配模型)'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_models');
    }
};
