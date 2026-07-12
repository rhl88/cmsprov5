<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_flows')) {
            return;
        }

        Schema::create('app_cmspro_flow_flows', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedTinyInteger('type')->default(2)->comment('类型：1-分类 2-流程');
            $table->unsignedTinyInteger('run_mode')->default(0)->comment('运行模式：0-无 1-在线执行 2-Win客户端 3-Linux客户端');
            $table->unsignedBigInteger('user_id')->default(0)->comment('所属用户ID');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('父分类ID（type=1时用，0为顶级）');
            $table->string('name', 100)->comment('名称');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->unsignedTinyInteger('debug')->default(0)->comment('调试模式：0-关闭 1-开启');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id');
            $table->index('parent_id');
            $table->index('type');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_flows` COMMENT '工作流-流程与分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_flows');
    }
};
