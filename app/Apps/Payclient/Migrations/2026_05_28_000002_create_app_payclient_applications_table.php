<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payclient_applications')) {
            return;
        }

        Schema::create('app_payclient_applications', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('app_name', 100)->comment('项目名称');
            $table->text('app_description')->comment('项目描述');
            $table->string('contact_name', 50)->comment('联系人');
            $table->string('contact_email', 100)->comment('邮箱');
            $table->string('contact_phone', 20)->comment('电话');
            $table->string('notify_url', 500)->nullable()->comment('通知地址');
            $table->string('callback_url', 500)->nullable()->comment('回调地址');
            $table->string('apply_key', 64)->unique()->comment('申请标识');
            $table->string('apply_secret', 128)->comment('申请密钥');
            $table->unsignedTinyInteger('status')->default(0)->index()->comment('状态：0-待审核 1-已通过 2-已拒绝');
            $table->unsignedBigInteger('server_project_id')->nullable()->comment('服务端项目ID');
            $table->string('server_app_id', 64)->nullable()->comment('服务端API Key');
            $table->text('server_app_secret')->nullable()->comment('服务端API Secret');
            $table->string('review_remark', 500)->nullable()->comment('审核备注');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_payclient_applications` COMMENT '支付客户端-项目申请表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payclient_applications');
    }
};
