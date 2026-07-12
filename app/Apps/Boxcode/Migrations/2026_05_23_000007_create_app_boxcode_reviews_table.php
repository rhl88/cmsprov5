<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_reviews')) {
            return;
        }

        Schema::create('app_boxcode_reviews', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('software_id')->comment('软件ID，关联app_boxcode_software表');
            $table->unsignedBigInteger('user_id')->comment('评价用户ID');
            $table->string('user_name', 50)->comment('评价用户名');
            $table->unsignedTinyInteger('rating')->comment('评分（1-5）');
            $table->text('content')->nullable()->comment('评价内容');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('software_id', 'idx_review_software');
            $table->index('user_id', 'idx_review_user');
        });
        DB::statement("ALTER TABLE `app_boxcode_reviews` COMMENT '软件仓库-评价表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_reviews');
    }
};
