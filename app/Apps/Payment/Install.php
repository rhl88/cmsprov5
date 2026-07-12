<?php

namespace App\Apps\Payment;

use App\Apps\Payment\Models\PayChannel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class Install
{
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultChannels();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
    }

    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Payment迁移执行失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('Payment迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedDefaultChannels(): void
    {
        if (!Schema::hasTable('app_payment_channels')) {
            return;
        }

        $channels = [
            ['code' => 'wechat', 'name' => '微信支付', 'icon' => '/CmsProUi/icon/wechat.png', 'config_schema' => $this->getWechatSchema(), 'status' => 1],
            ['code' => 'alipay', 'name' => '支付宝', 'icon' => '/CmsProUi/icon/alipay.png', 'config_schema' => $this->getAlipaySchema(), 'status' => 1],
            ['code' => 'unionpay', 'name' => '银联支付', 'icon' => '/CmsProUi/icon/unionpay.png', 'config_schema' => $this->getUnionpaySchema(), 'status' => 1],
            ['code' => 'stripe', 'name' => 'Stripe', 'icon' => '/CmsProUi/icon/stripe.png', 'config_schema' => $this->getStripeSchema(), 'status' => 0],
            ['code' => 'paypal', 'name' => 'PayPal', 'icon' => '/CmsProUi/icon/paypal.png', 'config_schema' => $this->getPaypalSchema(), 'status' => 0],
            ['code' => 'jdpay', 'name' => '京东支付', 'icon' => '/CmsProUi/icon/jd_pay.png', 'config_schema' => $this->getJdpaySchema(), 'status' => 0],
            ['code' => 'qqpay', 'name' => 'QQ钱包', 'icon' => '/CmsProUi/icon/qq_wallet.png', 'config_schema' => $this->getQqpaySchema(), 'status' => 0],
            ['code' => 'douyinpay', 'name' => '抖音支付', 'icon' => '/CmsProUi/icon/douyin.png', 'config_schema' => $this->getDouyinpaySchema(), 'status' => 0],
            ['code' => 'kuaishoupay', 'name' => '快手支付', 'icon' => '/CmsProUi/icon/kuaishou.png', 'config_schema' => $this->getKuaishoupaySchema(), 'status' => 0],
            ['code' => 'baidupay', 'name' => '百度支付', 'icon' => '/CmsProUi/icon/baidu.png', 'config_schema' => $this->getBaidupaySchema(), 'status' => 0],
            ['code' => 'meituanpay', 'name' => '美团支付', 'icon' => '/CmsProUi/icon/meituan.png', 'config_schema' => $this->getMeituanpaySchema(), 'status' => 0],
            ['code' => 'bestpay', 'name' => '翼支付', 'icon' => '/CmsProUi/icon/best.png', 'config_schema' => $this->getBestpaySchema(), 'status' => 0],
            ['code' => 'dcep', 'name' => '数字人民币', 'icon' => '/CmsProUi/icon/dcep.png', 'config_schema' => $this->getDcepSchema(), 'status' => 0],
            ['code' => 'lianlianpay', 'name' => '连连支付', 'icon' => '/CmsProUi/icon/lianlian.png', 'config_schema' => $this->getLianlianpaySchema(), 'status' => 0],
        ];

        foreach ($channels as $channel) {
            $existing = PayChannel::where('code', $channel['code'])->first();
            if (!$existing) {
                PayChannel::create($channel);
            } elseif (!empty($channel['config_schema'])) {
                $existing->update(['config_schema' => $channel['config_schema']]);
            }
        }
    }

    protected function getWechatSchema(): array
    {
        return [
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'app_id', 'title' => '应用ID（公众号/小程序/APP）', 'type' => 'text'],
            ['name' => 'api_v3_key', 'title' => 'APIv3密钥', 'type' => 'password'],
            ['name' => 'merchant_private_key_path', 'title' => '商户API私钥路径（相对于storage）', 'type' => 'text'],
            ['name' => 'merchant_cert_serial_no', 'title' => '商户API证书序列号', 'type' => 'text'],
            ['name' => 'wechat_public_key_id', 'title' => '微信支付公钥ID（可选）', 'type' => 'text'],
            ['name' => 'wechat_public_key_path', 'title' => '微信支付公钥路径（相对于storage，可选）', 'type' => 'text'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getAlipaySchema(): array
    {
        return [
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'merchant_private_key', 'title' => '应用私钥', 'type' => 'textarea'],
            ['name' => 'alipay_public_key', 'title' => '支付宝公钥', 'type' => 'textarea'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
            ['name' => 'return_url', 'title' => '同步跳转地址', 'type' => 'text'],
        ];
    }

    protected function getUnionpaySchema(): array
    {
        return [
            ['name' => 'mer_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'cert_id', 'title' => '证书ID', 'type' => 'text'],
            ['name' => 'private_key_path', 'title' => '商户私钥路径（相对于storage）', 'type' => 'text'],
            ['name' => 'public_key_path', 'title' => '银联公钥路径（相对于storage）', 'type' => 'text'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
            ['name' => 'front_url', 'title' => '前台跳转地址', 'type' => 'text'],
            ['name' => 'sandbox', 'title' => '沙箱模式', 'type' => 'switch'],
        ];
    }

    protected function getStripeSchema(): array
    {
        return [
            ['name' => 'publishable_key', 'title' => '公钥', 'type' => 'text'],
            ['name' => 'secret_key', 'title' => '密钥', 'type' => 'password'],
            ['name' => 'webhook_secret', 'title' => 'Webhook签名密钥', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getPaypalSchema(): array
    {
        return [
            ['name' => 'client_id', 'title' => 'Client ID', 'type' => 'text'],
            ['name' => 'client_secret', 'title' => 'Client Secret', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
            ['name' => 'sandbox', 'title' => '沙箱模式', 'type' => 'switch'],
        ];
    }

    protected function getJdpaySchema(): array
    {
        return [
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'des_key', 'title' => 'DES密钥', 'type' => 'password'],
            ['name' => 'rsa_public_key', 'title' => 'RSA公钥', 'type' => 'textarea'],
            ['name' => 'rsa_private_key', 'title' => 'RSA私钥', 'type' => 'textarea'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getQqpaySchema(): array
    {
        return [
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'op_user_passwd', 'title' => '操作员密码（退款用）', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getDouyinpaySchema(): array
    {
        return [
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getKuaishoupaySchema(): array
    {
        return [
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getBaidupaySchema(): array
    {
        return [
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getMeituanpaySchema(): array
    {
        return [
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getBestpaySchema(): array
    {
        return [
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'cert_path', 'title' => '证书路径', 'type' => 'text'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getDcepSchema(): array
    {
        return [
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'app_id', 'title' => '应用ID', 'type' => 'text'],
            ['name' => 'api_key', 'title' => 'API密钥', 'type' => 'password'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }

    protected function getLianlianpaySchema(): array
    {
        return [
            ['name' => 'mch_id', 'title' => '商户号', 'type' => 'text'],
            ['name' => 'rsa_private_key', 'title' => 'RSA私钥', 'type' => 'textarea'],
            ['name' => 'rsa_public_key', 'title' => 'RSA公钥', 'type' => 'textarea'],
            ['name' => 'notify_url', 'title' => '回调地址', 'type' => 'text'],
        ];
    }
}
