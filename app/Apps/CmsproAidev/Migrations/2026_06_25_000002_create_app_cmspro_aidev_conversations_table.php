<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aidev_conversations')) {
            return;
        }

        Schema::create('app_cmspro_aidev_conversations', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->comment('关联项目ID');
            $table->string('role', 20)->comment('角色：user/assistant/system');
            $table->text('content')->comment('消息内容');
            $table->json('generated_files')->nullable()->comment('生成的文件列表');
            $table->unsignedInteger('tokens_used')->default(0)->comment('消耗token数');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('project_id', 'idx_project_id');
            $table->index('role', 'idx_role');
        });

        DB::statement("ALTER TABLE `app_cmspro_aidev_conversations` COMMENT 'AI开发对话历史表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aidev_conversations');
    }
};
