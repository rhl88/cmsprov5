<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_points')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_points', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('student_id')->comment('学生ID');
            $table->integer('points')->default(0)->comment('积分余额');
            $table->string('source', 20)->comment('来源：school-学校 family-家庭');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['student_id', 'source'], 'uk_student_source');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_points` COMMENT '积分账户表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_points');
    }
};
