<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_software_filter_option')) {
            return;
        }

        Schema::create('app_boxcode_software_filter_option', function (Blueprint $table) {
            $table->unsignedBigInteger('software_id')->comment('软件ID，关联app_boxcode_software表');
            $table->unsignedBigInteger('filter_option_id')->comment('筛选选项ID，关联app_boxcode_filter_options表');
            $table->primary(['software_id', 'filter_option_id']);
            $table->index('filter_option_id', 'idx_sfo_filter_option');
        });
        DB::statement("ALTER TABLE `app_boxcode_software_filter_option` COMMENT '软件仓库-软件筛选关联表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_software_filter_option');
    }
};
