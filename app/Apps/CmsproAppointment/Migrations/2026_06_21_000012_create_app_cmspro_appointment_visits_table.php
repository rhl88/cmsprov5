<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_visits')) {
            return;
        }

        Schema::create('app_cmspro_appointment_visits', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('appointment_id')->comment('预约ID');
            $table->unsignedBigInteger('visitor_id')->comment('回访人ID');
            $table->text('content')->comment('回访内容');
            $table->unsignedTinyInteger('result')->default(3)->comment('回访结果：1-有效 2-无效 3-待跟进');
            $table->timestamp('next_visit_time')->nullable()->comment('下次回访时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('appointment_id', 'idx_appointment_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_visits` COMMENT '预约挂号-回访记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_visits');
    }
};
