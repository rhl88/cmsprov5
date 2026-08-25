<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 邮箱配置组初始化与动态生效测试
 *
 * 覆盖：email 配置组与 8 个 SMTP 配置项由迁移幂等创建、
 *       applyMailConfig 将后台配置动态覆盖到 config('mail.*')。
 */
class EmailConfigTest extends TestCase
{
    use RefreshDatabase;

    private const MAIL_CODES = [
        'mail_mailer', 'mail_host', 'mail_port', 'mail_username',
        'mail_password', 'mail_scheme', 'mail_from_address', 'mail_from_name',
    ];

    public function test_迁移创建邮箱配置组和8个配置项(): void
    {
        $this->assertDatabaseHas('config_groups', [
            'code' => 'email',
            'name' => '邮箱配置',
        ]);

        foreach (self::MAIL_CODES as $code) {
            $this->assertDatabaseHas('config_items', ['code' => $code]);
        }

        $this->assertDatabaseHas('config_items', [
            'code' => 'mail_password',
            'type' => 'password',
        ]);
    }

    public function test_邮件配置动态覆盖smtp参数(): void
    {
        \DB::table('config_items')->where('code', 'mail_mailer')->update(['value' => 'smtp']);
        \DB::table('config_items')->where('code', 'mail_host')->update(['value' => 'smtp.example.com']);
        \DB::table('config_items')->where('code', 'mail_port')->update(['value' => '587']);
        \DB::table('config_items')->where('code', 'mail_username')->update(['value' => 'user@example.com']);
        \DB::table('config_items')->where('code', 'mail_password')->update(['value' => 'secret']);
        \DB::table('config_items')->where('code', 'mail_scheme')->update(['value' => 'tls']);
        \DB::table('config_items')->where('code', 'mail_from_address')->update(['value' => 'no-reply@example.com']);
        \DB::table('config_items')->where('code', 'mail_from_name')->update(['value' => 'CmsPro']);

        $provider = $this->app->getProvider(AppServiceProvider::class);
        $method = new \ReflectionMethod($provider, 'applyMailConfig');
        $method->invoke($provider);

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('user@example.com', config('mail.mailers.smtp.username'));
        $this->assertSame('secret', config('mail.mailers.smtp.password'));
        // tls 映射为 Symfony Mailer 的 smtp scheme（STARTTLS）
        $this->assertSame('smtp', config('mail.mailers.smtp.scheme'));
        $this->assertSame('no-reply@example.com', config('mail.from.address'));
        $this->assertSame('CmsPro', config('mail.from.name'));
    }
}