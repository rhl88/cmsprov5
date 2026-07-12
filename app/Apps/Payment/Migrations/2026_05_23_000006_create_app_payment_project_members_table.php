<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_project_members')) {
            return;
        }

        Schema::create('app_payment_project_members', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->index('idx_project_member_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('admin_user_id')->index('idx_project_member_user')->comment('管理员ID，关联admin_users表');
            $table->string('role', 30)->comment('角色：owner/admin/viewer');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_project_members` COMMENT '支付-项目成员表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_project_members');
    }
};
