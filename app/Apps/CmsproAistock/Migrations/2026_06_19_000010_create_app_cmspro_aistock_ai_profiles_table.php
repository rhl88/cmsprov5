<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * AI配置档案表 - 支持多套AI服务配置保存与切换
     */
    public function up(): void
    {
        Schema::create('app_cmspro_aistock_ai_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->comment('配置名称');
            $table->string('provider', 50)->default('deepseek')->comment('AI服务商标识');
            $table->string('base_url', 255)->default('https://api.deepseek.com/v1')->comment('API基础地址');
            $table->string('api_key', 255)->default('')->comment('API密钥');
            $table->string('model', 100)->default('deepseek-chat')->comment('模型名称');
            $table->decimal('temperature', 3, 2)->default(0.70)->comment('温度参数');
            $table->tinyInteger('is_active')->default(0)->comment('是否当前激活 1=是');
            $table->tinyInteger('status')->default(1)->comment('状态 1=启用 0=禁用');
            $table->datetime('create_time')->nullable()->comment('创建时间');
            $table->datetime('update_time')->nullable()->comment('更新时间');
            $table->index('is_active');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_ai_profiles');
    }
};
