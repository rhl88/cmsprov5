<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('licenses')) {
            return;
        }

        Schema::create('licenses', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('domain', 255)->unique()->comment('授权域名');
            $table->string('license_type', 50)->comment('授权类型：企业版/专业版/个人版');
            $table->string('customer_name', 255)->comment('客户/公司名称');
            $table->dateTime('authorized_at')->comment('授权时间');
            $table->dateTime('expires_at')->comment('到期时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0=禁用 1=启用');
            $table->text('remark')->nullable()->comment('备注');
            $table->timestamp('created_at')->nullable()->comment('创建时间');
            $table->timestamp('updated_at')->nullable()->comment('更新时间');

            $table->index('domain', 'idx_domain');
            $table->index('status', 'idx_status');
            $table->index('expires_at', 'idx_expires_at');
        });
        DB::statement("ALTER TABLE `licenses` COMMENT '域名授权表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
