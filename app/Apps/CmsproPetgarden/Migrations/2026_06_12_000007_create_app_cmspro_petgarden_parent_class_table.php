<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_parent_class')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_parent_class', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->comment('家长ID，关联app_cmspro_petgarden_parents表');
            $table->unsignedBigInteger('class_id')->comment('班级ID，关联app_cmspro_petgarden_classes表');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->unique(['parent_id', 'class_id'], 'uk_parent_class');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_parent_class` COMMENT '家长班级关系表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_parent_class');
    }
};
