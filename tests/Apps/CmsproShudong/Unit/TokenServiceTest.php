<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Token;
use App\Apps\CmsproShudong\Services\TokenService;
use App\Models\User;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-API Token 服务单元测试
 * 验证 Token 创建、校验（有效/无效/过期）4 个场景
 */
class TokenServiceTest extends TestCase
{
    private TokenService $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(TokenService::class);

        // 创建测试用户
        // User 模型 CREATED_AT='create_time'/UPDATED_AT='update_time'，$timestamps=true（默认）
        // 故 create_time/update_time 由 Laravel 自动设置
        // status 字段 DB 默认为 1（启用），gender 默认为 0（未知）
        $this->user = User::create([
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * 场景 1：创建 Token 返回 60 位明文，且数据库存在对应记录
     */
    public function test_create_token_returns_plain_token(): void
    {
        $result = $this->service->create($this->user->id, '测试Token');

        $this->assertNotEmpty($result['token']);
        $this->assertEquals(60, strlen($result['token']));
        $this->assertDatabaseHas('app_cmspro_shudong_tokens', [
            'id' => $result['token_id'],
            'user_id' => $this->user->id,
        ]);
    }

    /**
     * 场景 2：有效 Token 校验返回 User
     */
    public function test_validate_token_returns_user_for_valid(): void
    {
        $result = $this->service->create($this->user->id, '测试Token');
        $user = $this->service->validate($result['token']);

        $this->assertNotNull($user);
        $this->assertEquals($this->user->id, $user->id);
    }

    /**
     * 场景 3：无效 Token 字符串校验返回 null
     */
    public function test_validate_token_returns_null_for_invalid(): void
    {
        $user = $this->service->validate('invalid-token-string');
        $this->assertNull($user);
    }

    /**
     * 场景 4：过期 Token 校验返回 null
     * 创建 1 天过期 Token，手动置为过期后校验
     */
    public function test_validate_token_returns_null_for_expired(): void
    {
        $result = $this->service->create($this->user->id, '过期Token', 1);
        // 手动设置为已过期
        Token::where('id', $result['token_id'])->update([
            'expires_at' => now()->subMinute(),
            'update_time' => now(),
        ]);

        $user = $this->service->validate($result['token']);
        $this->assertNull($user);
    }
}
