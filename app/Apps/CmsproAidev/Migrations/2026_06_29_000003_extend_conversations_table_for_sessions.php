<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_conversations')) {
            return;
        }

        // 添加 session_id 字段
        if (!Schema::hasColumn('app_cmspro_aidev_conversations', 'session_id')) {
            Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
                $table->unsignedBigInteger('session_id')->nullable()->after('project_id')->comment('关联会话ID');
            });
        }

        // 添加 model 字段
        if (!Schema::hasColumn('app_cmspro_aidev_conversations', 'model')) {
            Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
                $table->string('model', 100)->nullable()->after('role')->comment('使用的模型名称');
            });
        }

        // 添加 thinking_content 字段
        if (!Schema::hasColumn('app_cmspro_aidev_conversations', 'thinking_content')) {
            Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
                $table->mediumText('thinking_content')->nullable()->after('content')->comment('思考过程');
            });
        }

        // 添加 input_images 字段
        if (!Schema::hasColumn('app_cmspro_aidev_conversations', 'input_images')) {
            Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
                $table->json('input_images')->nullable()->after('generated_files')->comment('用户上传的图片路径');
            });
        }

        // 添加索引
        try {
            Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
                $table->index('session_id', 'idx_session_id');
            });
        } catch (\Throwable $e) {
            // 索引已存在
        }

        // 数据迁移：为每个 project 创建默认 session，将旧消息归入
        $this->migrateExistingConversations();
    }

    private function migrateExistingConversations(): void
    {
        $projects = DB::table('app_cmspro_aidev_projects')->get(['id', 'name']);

        foreach ($projects as $project) {
            // 检查是否已有 session
            $existingSession = DB::table('app_cmspro_aidev_sessions')
                ->where('project_id', $project->id)
                ->first();

            if ($existingSession) {
                continue;
            }

            // 创建默认 session
            $sessionId = DB::table('app_cmspro_aidev_sessions')->insertGetId([
                'project_id' => $project->id,
                'title' => '默认会话',
                'parent_id' => null,
                'model_id' => null,
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);

            // 将旧消息归入默认 session
            DB::table('app_cmspro_aidev_conversations')
                ->where('project_id', $project->id)
                ->whereNull('session_id')
                ->update(['session_id' => $sessionId]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_conversations')) {
            return;
        }

        Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
            $table->dropIndex('idx_session_id');
            $table->dropColumn(['session_id', 'model', 'thinking_content', 'input_images']);
        });
    }
};
