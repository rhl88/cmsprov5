<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_institutions')) {
            return;
        }

        Schema::create('app_cmspro_appointment_institutions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('机构名称');
            $table->string('short_name', 50)->comment('机构简称');
            $table->unsignedTinyInteger('type')->comment('机构类型：1-综合医院 2-中医院 3-中西医结合医院 4-专科医院 5-社区卫生服务中心 6-社区卫生服务站 7-乡镇卫生院 8-村卫生室 9-门诊部 10-备案中医诊所 11-医务室/卫生所');
            $table->string('level', 20)->comment('医院等级');
            $table->string('province', 20)->nullable()->comment('省份');
            $table->string('city', 20)->nullable()->comment('城市');
            $table->string('district', 20)->nullable()->comment('区县');
            $table->string('region_code', 9)->nullable()->comment('区县区划代码');
            $table->string('street_code', 9)->nullable()->comment('街道区划代码');
            $table->string('address', 255)->comment('详细地址');
            $table->decimal('longitude', 10, 7)->nullable()->comment('经度');
            $table->decimal('latitude', 10, 7)->nullable()->comment('纬度');
            $table->string('phone', 20)->nullable()->comment('联系电话');
            $table->string('logo', 255)->nullable()->comment('机构Logo');
            $table->json('images')->nullable()->comment('机构图片集');
            $table->text('introduction')->comment('机构简介');
            $table->unsignedTinyInteger('is_featured')->default(0)->comment('是否推荐：0-否 1-是');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('type', 'idx_type');
            $table->index('city', 'idx_city');
            $table->index('is_featured', 'idx_is_featured');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_institutions` COMMENT '预约挂号-机构表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_institutions');
    }
};
