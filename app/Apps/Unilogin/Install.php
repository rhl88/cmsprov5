<?php

namespace App\Apps\Unilogin;

use App\Apps\Unilogin\Models\Channel;
use App\Apps\Unilogin\Models\MessageTemplate;
use App\Apps\Unilogin\Models\RiskRule;
use App\Apps\Unilogin\Models\SystemSetting;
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
        $this->seedDefaultTemplates();
        $this->seedDefaultRiskRules();
        $this->seedDefaultSettings();
    }

    public function uninstall(): void
    {
        $this->rollbackMigrations();

        Cache::forget('unilogin_settings');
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
                    Log::error('应用迁移执行失败', [
                        'app' => 'unilogin',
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
                    Log::error('Unilogin迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function seedDefaultChannels(): void
    {
        if (!Schema::hasTable('app_unilogin_channels')) {
            return;
        }

        $channels = [
            ['channel_code' => 'github', 'channel_name' => 'GitHub', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://github.com/login/oauth/authorize', 'token_url' => 'https://github.com/login/oauth/access_token', 'userinfo_url' => 'https://api.github.com/user', 'scope' => 'user:email', 'icon' => 'fa fa-github', 'sort_order' => 1, 'status' => 0],
            ['channel_code' => 'google', 'channel_name' => 'Google', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth', 'token_url' => 'https://oauth2.googleapis.com/token', 'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo', 'scope' => 'openid profile email', 'icon' => 'fa fa-google', 'sort_order' => 2, 'status' => 0],
            ['channel_code' => 'wechat', 'channel_name' => '微信', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://open.weixin.qq.com/connect/oauth2/authorize', 'token_url' => 'https://api.weixin.qq.com/sns/oauth2/access_token', 'userinfo_url' => 'https://api.weixin.qq.com/sns/userinfo', 'scope' => 'snsapi_userinfo', 'icon' => 'fa fa-wechat', 'sort_order' => 3, 'status' => 0],
            ['channel_code' => 'qq', 'channel_name' => 'QQ', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://graph.qq.com/oauth2.0/authorize', 'token_url' => 'https://graph.qq.com/oauth2.0/token', 'userinfo_url' => 'https://graph.qq.com/user/get_user_info', 'scope' => 'get_user_info', 'icon' => 'fa fa-qq', 'sort_order' => 4, 'status' => 0],
            ['channel_code' => 'weibo', 'channel_name' => '微博', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://api.weibo.com/oauth2/authorize', 'token_url' => 'https://api.weibo.com/oauth2/access_token', 'userinfo_url' => 'https://api.weibo.com/2/users/show.json', 'scope' => 'email', 'icon' => 'fa fa-weibo', 'sort_order' => 5, 'status' => 0],
            ['channel_code' => 'dingtalk', 'channel_name' => '钉钉', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://login.dingtalk.com/oauth2/auth', 'token_url' => 'https://api.dingtalk.com/v1.0/oauth2/userAccessToken', 'userinfo_url' => '', 'scope' => 'openid', 'icon' => 'fa fa-comment', 'sort_order' => 6, 'status' => 0],
            ['channel_code' => 'feishu', 'channel_name' => '飞书', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://passport.feishu.cn/suite/passport/oauth/authorize', 'token_url' => 'https://open.feishu.cn/open-apis/authen/v1/oidc/access_token', 'userinfo_url' => 'https://open.feishu.cn/open-apis/authen/v1/user_info', 'scope' => 'openid profile email', 'icon' => 'fa fa-paper-plane', 'sort_order' => 7, 'status' => 0],
            ['channel_code' => 'microsoft', 'channel_name' => 'Microsoft', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize', 'token_url' => 'https://login.microsoftonline.com/common/oauth2/v2.0/token', 'userinfo_url' => 'https://graph.microsoft.com/v1.0/me', 'scope' => 'openid profile email User.Read', 'icon' => 'fa fa-windows', 'sort_order' => 8, 'status' => 0],
            ['channel_code' => 'apple', 'channel_name' => 'Apple', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://appleid.apple.com/auth/authorize', 'token_url' => 'https://appleid.apple.com/auth/token', 'userinfo_url' => '', 'scope' => 'name email', 'icon' => 'fa fa-apple', 'sort_order' => 9, 'status' => 0],
            ['channel_code' => 'twitter', 'channel_name' => '推特/X', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://twitter.com/i/oauth2/authorize', 'token_url' => 'https://api.twitter.com/2/oauth2/token', 'userinfo_url' => 'https://api.twitter.com/2/users/me', 'scope' => 'tweet.read users.read', 'icon' => 'fa fa-twitter', 'sort_order' => 10, 'status' => 0],
            ['channel_code' => 'facebook', 'channel_name' => 'Facebook', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://www.facebook.com/v18.0/dialog/oauth', 'token_url' => 'https://graph.facebook.com/v18.0/oauth/access_token', 'userinfo_url' => 'https://graph.facebook.com/me', 'scope' => 'email public_profile', 'icon' => 'fa fa-facebook', 'sort_order' => 11, 'status' => 0],
            ['channel_code' => 'linkedin', 'channel_name' => 'LinkedIn', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://www.linkedin.com/oauth/v2/authorization', 'token_url' => 'https://www.linkedin.com/oauth/v2/accessToken', 'userinfo_url' => 'https://api.linkedin.com/v2/userinfo', 'scope' => 'openid profile email', 'icon' => 'fa fa-linkedin', 'sort_order' => 12, 'status' => 0],
            ['channel_code' => 'douyin', 'channel_name' => '抖音', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://open.douyin.com/platform/oauth/connect', 'token_url' => 'https://open.douyin.com/oauth/access_token', 'userinfo_url' => 'https://open.douyin.com/oauth/userinfo', 'scope' => 'user_info', 'icon' => 'fa fa-music', 'sort_order' => 13, 'status' => 0],
            ['channel_code' => 'gitee', 'channel_name' => 'Gitee', 'channel_type' => 'oauth2', 'client_id' => '', 'client_secret' => '', 'authorize_url' => 'https://gitee.com/oauth/authorize', 'token_url' => 'https://gitee.com/oauth/token', 'userinfo_url' => 'https://gitee.com/api/v5/user', 'scope' => 'user_info emails', 'icon' => 'fa fa-git', 'sort_order' => 14, 'status' => 0],
            ['channel_code' => 'email_code', 'channel_name' => '邮箱验证码', 'channel_type' => 'email_code', 'client_id' => '', 'client_secret' => '', 'icon' => 'fa fa-envelope', 'sort_order' => 15, 'status' => 0],
        ];

        foreach ($channels as $channel) {
            if (!Channel::where('channel_code', $channel['channel_code'])->exists()) {
                Channel::create($channel);
            }
        }
    }

    protected function seedDefaultTemplates(): void
    {
        if (!Schema::hasTable('app_unilogin_message_templates')) {
            return;
        }

        $templates = [
            ['template_code' => 'REGISTER_VERIFY', 'template_name' => '注册验证码', 'template_type' => 3, 'subject' => '注册验证码', 'content' => '您的注册验证码为：{{code}}，有效期5分钟。', 'variables' => ['code'], 'status' => 1],
            ['template_code' => 'LOGIN_VERIFY', 'template_name' => '登录验证码', 'template_type' => 3, 'subject' => '登录验证码', 'content' => '您的登录验证码为：{{code}}，有效期5分钟。', 'variables' => ['code'], 'status' => 1],
            ['template_code' => 'PASSWORD_RESET', 'template_name' => '密码重置验证码', 'template_type' => 3, 'subject' => '密码重置验证码', 'content' => '您正在重置密码，验证码为：{{code}}，有效期5分钟。', 'variables' => ['code'], 'status' => 1],
            ['template_code' => 'BIND_ACCOUNT', 'template_name' => '账号绑定验证码', 'template_type' => 3, 'subject' => '账号绑定验证码', 'content' => '您正在绑定账号，验证码为：{{code}}，有效期5分钟。', 'variables' => ['code'], 'status' => 1],
            ['template_code' => 'TWO_FA_CODE', 'template_name' => '双因素认证验证码', 'template_type' => 3, 'subject' => '双因素认证验证码', 'content' => '您的双因素认证验证码为：{{code}}，有效期5分钟。', 'variables' => ['code'], 'status' => 1],
            ['template_code' => 'WELCOME', 'template_name' => '欢迎邮件', 'template_type' => 1, 'subject' => '欢迎注册', 'content' => '欢迎注册{{system_name}}！', 'variables' => ['system_name'], 'status' => 1],
        ];

        foreach ($templates as $tpl) {
            if (!MessageTemplate::where('template_code', $tpl['template_code'])->exists()) {
                MessageTemplate::create($tpl);
            }
        }
    }

    protected function seedDefaultRiskRules(): void
    {
        if (!Schema::hasTable('app_unilogin_risk_rules')) {
            return;
        }

        $rules = [
            ['rule_code' => 'login_fail_5', 'rule_name' => '连续登录失败5次', 'rule_type' => 'login_rate', 'conditions' => ['max_attempts' => 5, 'window_minutes' => 30], 'action' => 'block', 'priority' => 10, 'status' => 1],
            ['rule_code' => 'ip_login_rate', 'rule_name' => '单IP高频登录', 'rule_type' => 'login_rate', 'conditions' => ['max_attempts' => 20, 'window_minutes' => 5], 'action' => 'captcha', 'priority' => 5, 'status' => 1],
        ];

        foreach ($rules as $rule) {
            if (!RiskRule::where('rule_code', $rule['rule_code'])->exists()) {
                RiskRule::create($rule);
            }
        }
    }

    protected function seedDefaultSettings(): void
    {
        if (!Schema::hasTable('app_unilogin_system_settings')) {
            return;
        }

        $settings = [
            ['key' => 'system_name', 'value' => 'UniLogin', 'category' => 'basic'],
            ['key' => 'enable_registration', 'value' => 'true', 'category' => 'advanced'],
            ['key' => 'enable_social_login', 'value' => 'true', 'category' => 'advanced'],
            ['key' => 'enable_2fa', 'value' => 'true', 'category' => 'advanced'],
            ['key' => 'max_login_attempts', 'value' => '5', 'category' => 'advanced'],
            ['key' => 'lock_duration', 'value' => '30', 'category' => 'advanced'],
            ['key' => 'session_timeout', 'value' => '30', 'category' => 'advanced'],
            ['key' => 'password_min_length', 'value' => '8', 'category' => 'advanced'],
            ['key' => 'enable_captcha', 'value' => 'true', 'category' => 'advanced'],
        ];

        foreach ($settings as $setting) {
            if (!SystemSetting::where('key', $setting['key'])->exists()) {
                SystemSetting::create($setting);
            }
        }
    }
}
