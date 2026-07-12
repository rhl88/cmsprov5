<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_project_applications')) {
            return;
        }

        Schema::create('app_payment_project_applications', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('app_name', 100)->comment('申请项目名称');
            $table->text('app_description')->comment('项目描述');
            $table->string('contact_name', 50)->comment('联系人姓名');
            $table->string('contact_email', 100)->comment('联系邮箱');
            $table->string('contact_phone', 20)->comment('联系电话');
            $table->string('notify_url', 500)->nullable()->comment('异步通知地址');
            $table->string('callback_url', 500)->nullable()->comment('同步回调地址');
            $table->string('apply_key', 64)->unique()->comment('申请标识');
            $table->string('apply_secret', 128)->comment('申请密钥');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待审核 1-已通过 2-已拒绝');
            $table->unsignedBigInteger('project_id')->nullable()->comment('审核通过后关联的项目ID');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->timestamp('reviewed_at')->nullable()->comment('审核时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('status', 'idx_application_status');
            $table->index('project_id', 'idx_application_project');
        });
        DB::statement("ALTER TABLE `app_payment_project_applications` COMMENT '支付项目申请表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_project_applications');
    }
};
