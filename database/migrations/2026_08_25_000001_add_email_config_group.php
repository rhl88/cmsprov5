<?php

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Database\Migrations\Migration;

/**
 * 补充系统内置「邮箱配置」分组及其 SMTP 配置项
 *
 * - 新增 email 配置组（sort=3，位于安全配置之后）
 * - 初始化 8 个 SMTP 配置项，对应 config/mail.php 标准参数
 * - 清理历史遗留的旧版 smtp_* 配置项（无代码引用，与 mail_* 系列语义重复）
 * - 幂等：updateOrCreate，可安全重复执行
 */
return new class extends Migration
{
    public function up(): void
    {
        $group = ConfigGroup::updateOrCreate(
            ['code' => 'email'],
            [
                'name' => '邮箱配置',
                'sort' => 3,
                'status' => 1,
            ]
        );

        // 清理历史遗留的旧版 smtp_* 配置项（applyMailConfig 仅读取 mail_* 系列）
        ConfigItem::whereIn('code', [
            'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password',
        ])->delete();

        $items = [
            ['name' => '邮件驱动', 'code' => 'mail_mailer', 'value' => 'smtp', 'type' => 'select', 'options' => [
                ['label' => 'SMTP', 'value' => 'smtp'],
                ['label' => 'Sendmail', 'value' => 'sendmail'],
                ['label' => '日志(log)', 'value' => 'log'],
            ], 'tips' => '邮件发送驱动，默认使用 SMTP；日志(log)模式不实际发送', 'sort' => 0],
            ['name' => '加密方式', 'code' => 'mail_scheme', 'value' => '', 'type' => 'select', 'options' => [
                ['label' => '不加密', 'value' => ''],
                ['label' => 'TLS', 'value' => 'tls'],
                ['label' => 'SSL', 'value' => 'ssl'],
            ], 'tips' => 'SMTP 传输加密协议，常见 465 端口用 SSL、587 端口用 TLS', 'sort' => 1],
            ['name' => 'SMTP 主机', 'code' => 'mail_host', 'value' => '127.0.0.1', 'type' => 'text', 'options' => null, 'tips' => 'SMTP 服务器地址', 'sort' => 2],
            ['name' => 'SMTP 端口', 'code' => 'mail_port', 'value' => '2525', 'type' => 'number', 'options' => null, 'tips' => 'SMTP 服务器端口，常见 25/465/587/2525', 'sort' => 3],
            ['name' => 'SMTP 用户名', 'code' => 'mail_username', 'value' => '', 'type' => 'text', 'options' => null, 'tips' => 'SMTP 账号，留空表示无需认证', 'sort' => 4],
            ['name' => 'SMTP 密码', 'code' => 'mail_password', 'value' => '', 'type' => 'password', 'options' => null, 'tips' => 'SMTP 密码', 'sort' => 5],
            ['name' => '发件人地址', 'code' => 'mail_from_address', 'value' => 'hello@example.com', 'type' => 'text', 'options' => null, 'tips' => '发件邮箱地址', 'sort' => 6],
            ['name' => '发件人名称', 'code' => 'mail_from_name', 'value' => 'CmsPro', 'type' => 'text', 'options' => null, 'tips' => '发件人显示名称', 'sort' => 7],
        ];

        foreach ($items as $item) {
            ConfigItem::updateOrCreate(
                ['code' => $item['code']],
                array_merge($item, [
                    'group_id' => $group->id,
                    'status' => 1,
                ])
            );
        }
    }

    public function down(): void
    {
        ConfigItem::whereIn('code', [
            'mail_mailer', 'mail_host', 'mail_port', 'mail_username',
            'mail_password', 'mail_scheme', 'mail_from_address', 'mail_from_name',
        ])->delete();

        ConfigGroup::where('code', 'email')->delete();

        // 回滚时无法恢复历史遗留的 smtp_* 旧项（删除前未做备份，且无代码引用）
    }
};