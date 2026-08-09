<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_freebuffproxy_logs')) {
            return;
        }

        Schema::create('app_cmspro_freebuffproxy_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('account_id')->nullable()->comment('使用的 Freebuff 账号ID');
            $table->string('model', 100)->comment('请求模型');
            $table->unsignedTinyInteger('stream')->default(1)->comment('是否流式：1=是 0=否');
            $table->unsignedInteger('prompt_tokens')->nullable()->comment('输入 tokens');
            $table->unsignedInteger('completion_tokens')->nullable()->comment('输出 tokens');
            $table->unsignedInteger('total_tokens')->nullable()->comment('总 tokens');
            $table->unsignedInteger('duration_ms')->nullable()->comment('耗时（毫秒）');
            $table->string('status', 20)->default('success')->comment('状态：success/failed');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->string('client_ip', 45)->nullable()->comment('客户端 IP');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');

            $table->index('account_id', 'idx_account_id');
            $table->index('model', 'idx_model');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            DB::statement("ALTER TABLE app_cmspro_freebuffproxy_logs COMMENT 'Freebuff 代理调用日志表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_freebuffproxy_logs');
    }
};
