<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_project_refund_rules')) {
            return;
        }

        Schema::create('app_payment_project_refund_rules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->unique()->comment('项目ID（唯一），关联app_payment_projects表');
            $table->unsignedTinyInteger('auto_refund')->default(0)->comment('是否自动退款：0-否 1-是');
            $table->integer('max_refund_days')->default(30)->comment('最大可退款天数');
            $table->unsignedTinyInteger('partial_refund')->default(1)->comment('是否允许部分退款：0-否 1-是');
            $table->unsignedTinyInteger('require_review')->default(0)->comment('退款是否需要审核：0-否 1-是');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_project_refund_rules` COMMENT '支付-项目退款规则表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_project_refund_rules');
    }
};
