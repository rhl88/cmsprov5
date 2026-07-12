<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_reports')) {
            return;
        }

        Schema::create('app_boxcode_reports', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('software_id')->comment('被举报软件ID');
            $table->string('type', 30)->comment('举报类型：copyright/malware/spam/other');
            $table->text('description')->comment('举报描述');
            $table->string('evidence', 500)->nullable()->comment('证据URL');
            $table->unsignedBigInteger('reporter_id')->nullable()->comment('举报人ID');
            $table->string('status', 20)->default('pending')->comment('状态：pending/reviewing/resolved/rejected');
            $table->text('result')->nullable()->comment('处理结果');
            $table->json('counter_notice')->nullable()->comment('反通知信息（JSON）');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('status', 'idx_report_status');
            $table->index('software_id', 'idx_report_software');
        });
        DB::statement("ALTER TABLE `app_boxcode_reports` COMMENT '软件仓库-举报表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_reports');
    }
};
