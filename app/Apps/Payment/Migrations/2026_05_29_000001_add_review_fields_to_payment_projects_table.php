<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_projects')) {
            Schema::table('app_payment_projects', function (Blueprint $table) {
                if (!Schema::hasColumn('app_payment_projects', 'contact_name')) {
                    $table->string('contact_name', 50)->nullable()->after('status')->comment('联系人');
                }
                if (!Schema::hasColumn('app_payment_projects', 'contact_email')) {
                    $table->string('contact_email', 100)->nullable()->after('contact_name')->comment('联系邮箱');
                }
                if (!Schema::hasColumn('app_payment_projects', 'contact_phone')) {
                    $table->string('contact_phone', 20)->nullable()->after('contact_email')->comment('联系电话');
                }
                if (!Schema::hasColumn('app_payment_projects', 'app_description')) {
                    $table->text('app_description')->nullable()->after('contact_phone')->comment('项目描述');
                }
                if (!Schema::hasColumn('app_payment_projects', 'review_status')) {
                    $table->unsignedTinyInteger('review_status')->default(0)->after('app_description')->comment('审核状态：0-待审核 1-已通过 2-已拒绝');
                }
                if (!Schema::hasColumn('app_payment_projects', 'review_remark')) {
                    $table->string('review_remark', 500)->nullable()->after('review_status')->comment('审核备注');
                }
                if (!Schema::hasColumn('app_payment_projects', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable()->after('review_remark')->comment('审核时间');
                }
                if (!Schema::hasColumn('app_payment_projects', 'apply_key')) {
                    $table->string('apply_key', 100)->nullable()->unique()->after('reviewed_at')->comment('申请密钥标识');
                }
                if (!Schema::hasColumn('app_payment_projects', 'apply_secret')) {
                    $table->string('apply_secret', 255)->nullable()->after('apply_key')->comment('申请密钥（加密存储）');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_payment_projects')) {
            Schema::table('app_payment_projects', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('app_payment_projects', 'contact_name')) $columns[] = 'contact_name';
                if (Schema::hasColumn('app_payment_projects', 'contact_email')) $columns[] = 'contact_email';
                if (Schema::hasColumn('app_payment_projects', 'contact_phone')) $columns[] = 'contact_phone';
                if (Schema::hasColumn('app_payment_projects', 'app_description')) $columns[] = 'app_description';
                if (Schema::hasColumn('app_payment_projects', 'review_status')) $columns[] = 'review_status';
                if (Schema::hasColumn('app_payment_projects', 'review_remark')) $columns[] = 'review_remark';
                if (Schema::hasColumn('app_payment_projects', 'reviewed_at')) $columns[] = 'reviewed_at';
                if (Schema::hasColumn('app_payment_projects', 'apply_key')) $columns[] = 'apply_key';
                if (Schema::hasColumn('app_payment_projects', 'apply_secret')) $columns[] = 'apply_secret';
                if (!empty($columns)) $table->dropColumn($columns);
            });
        }
    }
};
