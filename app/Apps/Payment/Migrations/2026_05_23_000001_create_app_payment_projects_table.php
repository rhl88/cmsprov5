<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_projects')) {
            return;
        }

        Schema::create('app_payment_projects', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 64)->unique()->comment('项目编码（唯一标识）');
            $table->string('name', 100)->comment('项目名称');
            $table->text('description')->nullable()->comment('项目描述');
            $table->string('notify_url', 500)->nullable()->comment('异步通知地址');
            $table->string('callback_url', 500)->nullable()->comment('同步回调地址');
            $table->json('ip_whitelist')->nullable()->comment('IP白名单（JSON数组）');
            $table->integer('rate_limit')->default(0)->comment('速率限制（每分钟请求数）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_projects` COMMENT '支付-项目表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_projects');
    }
};
