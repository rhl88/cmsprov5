<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 新增订单状态：4-已发货
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `app_cmspro_pointshop_orders` MODIFY COLUMN `order_status` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '订单状态：0-待处理 1-已完成 2-已核验 3-已取消 4-已发货'");
    }

    /**
     * 回滚
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `app_cmspro_pointshop_orders` MODIFY COLUMN `order_status` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '订单状态：0-待处理 1-已完成 2-已核验 3-已取消'");
    }
};
