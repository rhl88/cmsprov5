<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_deepseek2api_logs')) {
            return;
        }

        Schema::create('app_cmspro_deepseek2api_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('request_id', 100)->comment('请求ID');
            $table->string('model', 100)->comment('模型');
            $table->unsignedTinyInteger('is_stream')->default(0)->comment('是否流式：0-否 1-是');
            $table->unsignedInteger('prompt_tokens')->nullable()->comment('Prompt Token数');
            $table->unsignedInteger('completion_tokens')->nullable()->comment('Completion Token数');
            $table->unsignedInteger('total_tokens')->nullable()->comment('总Token数');
            $table->unsignedInteger('duration_ms')->default(0)->comment('耗时(ms)');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-失败 1-成功');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->string('client_ip', 45)->nullable()->comment('客户端IP');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('request_id');
            $table->index('model');
            $table->index('create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_deepseek2api_logs` COMMENT 'DeepSeek2API 调用日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_deepseek2api_logs');
    }
};
