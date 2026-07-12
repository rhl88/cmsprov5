<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // 订单状态新增值5=退款中，status字段为integer类型无需修改表结构
        // 状态枚举：0=待支付, 1=已支付, 2=已关闭, 3=已退款, 4=部分退款, 5=退款中
    }

    public function down(): void
    {
        // 无需回滚
    }
};
