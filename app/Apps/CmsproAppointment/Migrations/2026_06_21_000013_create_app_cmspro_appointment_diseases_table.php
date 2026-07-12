<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_diseases')) {
            return;
        }

        Schema::create('app_cmspro_appointment_diseases', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('institution_id')->default(0)->comment('所属机构ID，0表示通用');
            $table->string('name', 100)->comment('疾病/专长名称');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('institution_id', 'idx_institution_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_diseases` COMMENT '预约挂号-疾病专长表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_diseases');
    }
};
