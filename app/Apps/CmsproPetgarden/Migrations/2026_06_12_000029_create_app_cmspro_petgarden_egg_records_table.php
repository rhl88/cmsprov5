<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_egg_records')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_egg_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('student_id')->comment('学生ID');
            $table->unsignedBigInteger('pet_type_id')->nullable()->comment('宠物类型ID');
            $table->string('content', 200)->nullable()->comment('敲蛋内容');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_egg_records` COMMENT '敲蛋记录表'");

        Schema::table('app_cmspro_petgarden_egg_records', function (Blueprint $table) {
            $table->index('student_id', 'idx_student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_egg_records');
    }
};
