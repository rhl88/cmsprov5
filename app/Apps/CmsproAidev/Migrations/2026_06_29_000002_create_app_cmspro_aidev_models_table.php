<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aidev_models')) {
            return;
        }

        Schema::create('app_cmspro_aidev_models', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('显示名称');
            $table->string('provider', 20)->default('openai')->comment('提供商：openai/deepseek/custom');
            $table->text('api_key')->nullable()->comment('API密钥（加密存储）');
            $table->string('api_base', 500)->nullable()->comment('API基础URL');
            $table->string('model', 100)->comment('模型标识');
            $table->unsignedInteger('max_tokens')->default(4000)->comment('最大Token数');
            $table->decimal('temperature', 3, 2)->default(0.70)->comment('创造性参数（0.00~9.99）');
            $table->unsignedTinyInteger('supports_vision')->default(0)->comment('是否支持图片：0-否 1-是');
            $table->unsignedTinyInteger('is_default')->default(0)->comment('是否默认：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1-启用 0-禁用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_aidev_models` COMMENT 'AI模型配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aidev_models');
    }
};
