<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_project_api_keys')) {
            return;
        }

        Schema::create('app_payment_project_api_keys', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->index('idx_api_key_project')->comment('项目ID，关联app_payment_projects表');
            $table->string('name', 100)->comment('密钥名称');
            $table->string('api_key', 64)->unique()->comment('API Key（唯一标识）');
            $table->text('api_secret')->comment('API Secret（加密存储）');
            $table->json('allowed_ips')->nullable()->comment('允许的IP列表（JSON数组）');
            $table->timestamp('last_used_at')->nullable()->comment('最后使用时间');
            $table->timestamp('expired_at')->nullable()->comment('过期时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_project_api_keys` COMMENT '支付-项目API密钥表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_project_api_keys');
    }
};
