<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_message_templates')) {
            return;
        }

        Schema::create('app_unilogin_message_templates', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('template_code', 50)->unique()->comment('模板编码（唯一标识）');
            $table->string('template_name', 100)->comment('模板名称');
            $table->tinyInteger('template_type')->comment('模板类型：1-邮件 2-短信');
            $table->string('subject', 255)->nullable()->comment('邮件主题（邮件模板用）');
            $table->text('content')->comment('模板内容（支持变量占位符）');
            $table->json('variables')->nullable()->comment('模板变量定义（JSON）');
            $table->tinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_unilogin_message_templates` COMMENT '统一登录-消息模板表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_message_templates');
    }
};
