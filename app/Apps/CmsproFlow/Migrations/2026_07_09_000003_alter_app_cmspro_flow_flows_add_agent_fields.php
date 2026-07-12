<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_flows')) {
            return;
        }

        if (!Schema::hasColumn('app_cmspro_flow_flows', 'template_id')) {
            Schema::table('app_cmspro_flow_flows', function (Blueprint $table) {
                $table->unsignedBigInteger('template_id')->default(0)->after('parent_id')->comment('关联的Agent模板ID，0=非模板创建');
                $table->string('agent_source', 20)->default('manual')->after('template_id')->comment('创建来源：manual-手动 llm-AI生成 template-模板创建');
                $table->string('description', 500)->nullable()->after('name')->comment('流程描述');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_cmspro_flow_flows')) {
            Schema::table('app_cmspro_flow_flows', function (Blueprint $table) {
                $table->dropColumn(['template_id', 'agent_source', 'description']);
            });
        }
    }
};
