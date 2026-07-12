<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_deepseek2api_sessions')) {
            return;
        }

        Schema::create('app_cmspro_deepseek2api_sessions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('session_key', 64)->comment('消息历史指纹');
            $table->string('chat_session_id', 100)->comment('DeepSeek 会话ID');
            $table->string('parent_message_id', 100)->nullable()->comment('下次请求使用的父消息ID');
            $table->string('model', 100)->comment('模型名称');
            $table->string('client_ip', 45)->nullable()->comment('客户端IP');
            $table->unsignedInteger('message_count')->default(0)->comment('映射时的消息数量');
            $table->dateTime('expires_at')->nullable()->comment('会话过期时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('session_key');
            $table->index('chat_session_id');
            $table->index('expires_at');
        });

        DB::statement("ALTER TABLE `app_cmspro_deepseek2api_sessions` COMMENT 'DeepSeek2API 会话映射表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_deepseek2api_sessions');
    }
};
