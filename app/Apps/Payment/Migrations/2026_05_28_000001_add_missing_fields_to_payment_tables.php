<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_channels') && !Schema::hasColumn('app_payment_channels', 'sort')) {
            Schema::table('app_payment_channels', function (Blueprint $table) {
                $table->integer('sort')->default(0)->after('status')->comment('排序');
            });
        }

        if (Schema::hasTable('app_payment_orders')) {
            Schema::table('app_payment_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('app_payment_orders', 'currency')) {
                    $table->string('currency', 10)->default('CNY')->after('fee_amount')->comment('币种');
                }
                if (!Schema::hasColumn('app_payment_orders', 'device_info')) {
                    $table->string('device_info', 255)->nullable()->after('client_ip')->comment('设备信息');
                }
            });
        }

        if (Schema::hasTable('app_payment_refunds')) {
            Schema::table('app_payment_refunds', function (Blueprint $table) {
                if (!Schema::hasColumn('app_payment_refunds', 'channel_error_code')) {
                    $table->string('channel_error_code', 50)->nullable()->after('channel_refund_no')->comment('渠道错误码');
                }
                if (!Schema::hasColumn('app_payment_refunds', 'channel_error_msg')) {
                    $table->string('channel_error_msg', 255)->nullable()->after('channel_error_code')->comment('渠道错误消息');
                }
            });
        }

        if (Schema::hasTable('app_payment_risk_ip_blacklist')) {
            Schema::table('app_payment_risk_ip_blacklist', function (Blueprint $table) {
                if (!Schema::hasColumn('app_payment_risk_ip_blacklist', 'project_id')) {
                    $table->unsignedBigInteger('project_id')->default(0)->after('id')->comment('项目ID，0为全局');
                }
                if (!Schema::hasColumn('app_payment_risk_ip_blacklist', 'status')) {
                    $table->unsignedTinyInteger('status')->default(1)->after('expired_at')->comment('状态：0-禁用 1-启用');
                }
            });
        }

        if (Schema::hasTable('app_payment_risk_device_fingerprints')) {
            Schema::table('app_payment_risk_device_fingerprints', function (Blueprint $table) {
                if (!Schema::hasColumn('app_payment_risk_device_fingerprints', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('fingerprint')->comment('关联用户ID');
                }
                if (!Schema::hasColumn('app_payment_risk_device_fingerprints', 'client_ip')) {
                    $table->string('client_ip', 45)->nullable()->after('user_id')->comment('客户端IP');
                }
            });
        }

        if (Schema::hasTable('app_payment_reconciliation_details') && !Schema::hasColumn('app_payment_reconciliation_details', 'channel_order_no')) {
            Schema::table('app_payment_reconciliation_details', function (Blueprint $table) {
                $table->string('channel_order_no', 128)->nullable()->after('order_no')->comment('渠道订单号');
            });
        }

        if (Schema::hasTable('app_payment_reconciliation_diffs')) {
            Schema::table('app_payment_reconciliation_diffs', function (Blueprint $table) {
                if (!Schema::hasColumn('app_payment_reconciliation_diffs', 'order_no')) {
                    $table->string('order_no', 64)->nullable()->after('type')->comment('订单号');
                }
                if (!Schema::hasColumn('app_payment_reconciliation_diffs', 'channel_order_no')) {
                    $table->string('channel_order_no', 128)->nullable()->after('order_no')->comment('渠道订单号');
                }
                if (!Schema::hasColumn('app_payment_reconciliation_diffs', 'status')) {
                    $table->unsignedTinyInteger('status')->default(0)->after('handled_at')->comment('状态：0-待处理 1-已处理');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_payment_channels') && Schema::hasColumn('app_payment_channels', 'sort')) {
            Schema::table('app_payment_channels', function (Blueprint $table) {
                $table->dropColumn('sort');
            });
        }

        if (Schema::hasTable('app_payment_orders')) {
            Schema::table('app_payment_orders', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('app_payment_orders', 'currency')) $columns[] = 'currency';
                if (Schema::hasColumn('app_payment_orders', 'device_info')) $columns[] = 'device_info';
                if (!empty($columns)) $table->dropColumn($columns);
            });
        }

        if (Schema::hasTable('app_payment_refunds')) {
            Schema::table('app_payment_refunds', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('app_payment_refunds', 'channel_error_code')) $columns[] = 'channel_error_code';
                if (Schema::hasColumn('app_payment_refunds', 'channel_error_msg')) $columns[] = 'channel_error_msg';
                if (!empty($columns)) $table->dropColumn($columns);
            });
        }

        if (Schema::hasTable('app_payment_risk_ip_blacklist')) {
            Schema::table('app_payment_risk_ip_blacklist', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('app_payment_risk_ip_blacklist', 'project_id')) $columns[] = 'project_id';
                if (Schema::hasColumn('app_payment_risk_ip_blacklist', 'status')) $columns[] = 'status';
                if (!empty($columns)) $table->dropColumn($columns);
            });
        }

        if (Schema::hasTable('app_payment_risk_device_fingerprints')) {
            Schema::table('app_payment_risk_device_fingerprints', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('app_payment_risk_device_fingerprints', 'user_id')) $columns[] = 'user_id';
                if (Schema::hasColumn('app_payment_risk_device_fingerprints', 'client_ip')) $columns[] = 'client_ip';
                if (!empty($columns)) $table->dropColumn($columns);
            });
        }

        if (Schema::hasTable('app_payment_reconciliation_details') && Schema::hasColumn('app_payment_reconciliation_details', 'channel_order_no')) {
            Schema::table('app_payment_reconciliation_details', function (Blueprint $table) {
                $table->dropColumn('channel_order_no');
            });
        }

        if (Schema::hasTable('app_payment_reconciliation_diffs')) {
            Schema::table('app_payment_reconciliation_diffs', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('app_payment_reconciliation_diffs', 'order_no')) $columns[] = 'order_no';
                if (Schema::hasColumn('app_payment_reconciliation_diffs', 'channel_order_no')) $columns[] = 'channel_order_no';
                if (Schema::hasColumn('app_payment_reconciliation_diffs', 'status')) $columns[] = 'status';
                if (!empty($columns)) $table->dropColumn($columns);
            });
        }
    }
};
