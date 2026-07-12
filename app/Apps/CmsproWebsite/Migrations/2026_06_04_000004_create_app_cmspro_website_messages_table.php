<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_website_messages')) {
            return;
        }

        Schema::create('app_cmspro_website_messages', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('联系人姓名');
            $table->string('email', 100)->nullable()->comment('邮箱');
            $table->string('phone', 20)->nullable()->comment('电话');
            $table->string('subject', 200)->nullable()->comment('主题');
            $table->text('content')->nullable()->comment('留言内容');
            $table->unsignedTinyInteger('is_read')->default(0)->comment('是否已读：0-未读 1-已读');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待处理 1-已处理');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('is_read', 'idx_is_read');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_website_messages` COMMENT '企业官网留言表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_website_messages');
    }
};
