<?php

namespace Tests\Unit\CmsproUsercenter;

use App\Apps\CmsproUsercenter\Services\OAuthService;
use Illuminate\Support\Facades\Cache;

class OAuthServiceTest extends UsercenterTestCase
{
    private OAuthService $oauth;
    private $testClient;
    private string $plainSecret;

    protected function setUp(): void
    {
        parent::setUp();

        $this->oauth = app(OAuthService::class);

        // 创建测试从站应用
        $result = $this->createMasterApp();
        $this->testClient = $result['app'];
        $this->plainSecret = $result['plain_secret'];
    }

    /**
     * 测试验证客户端 - 正确凭证
     */
    public function test_validate_client_with_correct_credentials(): void
    {
        $client = $this->oauth->validateClient(
            $this->testClient->app_id,
            $this->plainSecret
        );

        $this->assertNotNull($client);
        $this->assertEquals($this->testClient->app_id, $client->app_id);
    }

    /**
     * 测试验证客户端 - 错误密钥
     */
    public function test_validate_client_with_wrong_secret(): void
    {
        $client = $this->oauth->validateClient(
            $this->testClient->app_id,
            'wrong_secret'
        );

        $this->assertNull($client);
    }

    /**
     * 测试验证客户端 - 不存在的app_id
     */
    public function test_validate_client_with_nonexistent_app_id(): void
    {
        $client = $this->oauth->validateClient(
            'uc_nonexistent',
            'any_secret'
        );

        $this->assertNull($client);
    }

    /**
     * 测试创建授权码并换取令牌
     */
    public function test_create_auth_code_and_exchange(): void
    {
        $userId = 1;
        $redirectUri = $this->testClient->callback_url;
        $scope = 'user,points,finance';

        // 创建授权码
        $code = $this->oauth->createAuthCode($userId, $this->testClient->app_id, $redirectUri, $scope);
        $this->assertNotEmpty($code);

        // 用授权码换取令牌
        $result = $this->oauth->exchangeAuthCode(
            $code,
            $this->testClient->app_id,
            $this->plainSecret,
            $redirectUri
        );

        $this->assertArrayNotHasKey('error', $result);
        $this->assertArrayHasKey('access_token', $result);
        $this->assertArrayHasKey('refresh_token', $result);
        $this->assertEquals('Bearer', $result['token_type']);
        $this->assertEquals($scope, $result['scope']);
    }

    /**
     * 测试授权码一次性使用
     */
    public function test_auth_code_is_one_time_use(): void
    {
        $code = $this->oauth->createAuthCode(1, $this->testClient->app_id, $this->testClient->callback_url, 'user');

        // 第一次使用成功
        $result1 = $this->oauth->exchangeAuthCode($code, $this->testClient->app_id, $this->plainSecret, $this->testClient->callback_url);
        $this->assertArrayNotHasKey('error', $result1);

        // 第二次使用失败
        $result2 = $this->oauth->exchangeAuthCode($code, $this->testClient->app_id, $this->plainSecret, $this->testClient->callback_url);
        $this->assertArrayHasKey('error', $result2);
        $this->assertEquals('invalid_code', $result2['error']);
    }

    /**
     * 测试授权码回调地址不匹配
     */
    public function test_auth_code_redirect_uri_mismatch(): void
    {
        $code = $this->oauth->createAuthCode(1, $this->testClient->app_id, $this->testClient->callback_url, 'user');

        $result = $this->oauth->exchangeAuthCode($code, $this->testClient->app_id, $this->plainSecret, 'https://evil.com/callback');

        $this->assertArrayHasKey('error', $result);
        $this->assertEquals('invalid_redirect', $result['error']);
    }

    /**
     * 测试 access_token 验证
     */
    public function test_validate_access_token(): void
    {
        $tokens = $this->oauth->generateTokens(1, $this->testClient->app_id, 'user');

        $tokenData = $this->oauth->validateAccessToken($tokens['access_token']);

        $this->assertNotNull($tokenData);
        $this->assertEquals(1, $tokenData['user_id']);
        $this->assertEquals($this->testClient->app_id, $tokenData['app_id']);
    }

    /**
     * 测试无效 access_token
     */
    public function test_validate_invalid_access_token(): void
    {
        $tokenData = $this->oauth->validateAccessToken('uc_at_invalid_token');

        $this->assertNull($tokenData);
    }

    /**
     * 测试 refresh_token 刷新
     */
    public function test_refresh_access_token(): void
    {
        $tokens = $this->oauth->generateTokens(1, $this->testClient->app_id, 'user');

        $result = $this->oauth->refreshAccessToken($tokens['refresh_token'], $this->testClient->app_id, $this->plainSecret);

        $this->assertArrayNotHasKey('error', $result);
        $this->assertArrayHasKey('access_token', $result);
        $this->assertNotEquals($tokens['access_token'], $result['access_token']);
    }

    /**
     * 测试旧 refresh_token 不可重复使用
     */
    public function test_old_refresh_token_cannot_be_reused(): void
    {
        $tokens = $this->oauth->generateTokens(1, $this->testClient->app_id, 'user');

        // 第一次刷新成功
        $result1 = $this->oauth->refreshAccessToken($tokens['refresh_token'], $this->testClient->app_id, $this->plainSecret);
        $this->assertArrayNotHasKey('error', $result1);

        // 第二次使用旧 refresh_token 失败
        $result2 = $this->oauth->refreshAccessToken($tokens['refresh_token'], $this->testClient->app_id, $this->plainSecret);
        $this->assertArrayHasKey('error', $result2);
    }
}
