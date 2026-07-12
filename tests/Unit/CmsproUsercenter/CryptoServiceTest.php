<?php

namespace Tests\Unit\CmsproUsercenter;

use App\Apps\CmsproUsercenter\Services\CryptoService;

class CryptoServiceTest extends UsercenterTestCase
{
    private CryptoService $crypto;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crypto = new CryptoService();
    }

    /**
     * 测试签名生成与验证 - 正常情况
     */
    public function test_sign_and_verify_success(): void
    {
        $payload = '{"user_id":1,"amount":100}';
        $timestamp = now()->toDateTimeString();
        $secret = 'test_secret_key_123';

        $signature = $this->crypto->sign($payload, $timestamp, $secret);

        $this->assertTrue($this->crypto->verifySignature($payload, $timestamp, $signature, $secret));
    }

    /**
     * 测试签名验证 - 错误的密钥
     */
    public function test_verify_fails_with_wrong_secret(): void
    {
        $payload = '{"user_id":1}';
        $timestamp = now()->toDateTimeString();

        $signature = $this->crypto->sign($payload, $timestamp, 'correct_secret');

        $this->assertFalse($this->crypto->verifySignature($payload, $timestamp, $signature, 'wrong_secret'));
    }

    /**
     * 测试签名验证 - 错误的payload
     */
    public function test_verify_fails_with_wrong_payload(): void
    {
        $timestamp = now()->toDateTimeString();
        $secret = 'test_secret';

        $signature = $this->crypto->sign('original_payload', $timestamp, $secret);

        $this->assertFalse($this->crypto->verifySignature('tampered_payload', $timestamp, $signature, $secret));
    }

    /**
     * 测试时间戳验证 - 当前时间
     */
    public function test_verify_timestamp_current(): void
    {
        $this->assertTrue($this->crypto->verifyTimestamp(now()->toDateTimeString()));
    }

    /**
     * 测试时间戳验证 - 过期时间戳
     */
    public function test_verify_timestamp_expired(): void
    {
        $expired = now()->subSeconds(600)->toDateTimeString();
        $this->assertFalse($this->crypto->verifyTimestamp($expired));
    }

    /**
     * 测试时间戳验证 - 无效格式
     */
    public function test_verify_timestamp_invalid_format(): void
    {
        $this->assertFalse($this->crypto->verifyTimestamp('not_a_timestamp'));
    }

    /**
     * 测试生成 state 参数格式
     */
    public function test_generate_state_format(): void
    {
        $state = $this->crypto->generateState();

        $this->assertEquals(32, strlen($state));
        $this->assertMatchesRegularExpression('/^[0-9a-f]+$/', $state);
    }

    /**
     * 测试生成授权码格式
     */
    public function test_generate_auth_code_format(): void
    {
        $code = $this->crypto->generateAuthCode();

        $this->assertEquals(64, strlen($code));
        $this->assertMatchesRegularExpression('/^[0-9a-f]+$/', $code);
    }

    /**
     * 测试生成 access_token 格式
     */
    public function test_generate_access_token_format(): void
    {
        $token = $this->crypto->generateAccessToken();

        $this->assertStringStartsWith('uc_at_', $token);
        $this->assertEquals(6 + 64, strlen($token));
    }

    /**
     * 测试生成 refresh_token 格式
     */
    public function test_generate_refresh_token_format(): void
    {
        $token = $this->crypto->generateRefreshToken();

        $this->assertStringStartsWith('uc_rt_', $token);
        $this->assertEquals(6 + 64, strlen($token));
    }

    /**
     * 测试每次生成的token不同
     */
    public function test_generated_tokens_are_unique(): void
    {
        $token1 = $this->crypto->generateAccessToken();
        $token2 = $this->crypto->generateAccessToken();

        $this->assertNotEquals($token1, $token2);
    }
}
