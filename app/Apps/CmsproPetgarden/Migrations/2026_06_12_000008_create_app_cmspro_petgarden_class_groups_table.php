<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_class_groups')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_class_groups', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('class_id')->comment('班级ID，关联app_cmspro_petgarden_classes表');
            $table->string('name', 50)->comment('分组名称');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('class_id', 'idx_class_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_class_groups` COMMENT '班级分组表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_class_groups');
    }
};
