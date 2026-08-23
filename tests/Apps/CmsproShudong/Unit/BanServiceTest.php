<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Services\BanService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-封禁服务单元测试
 * 验证 isBanned / add / remove 三个核心方法
 * 覆盖：干净用户、生效封禁、过期封禁、永久封禁、新增记录、解除封禁 6 个场景
 */
class BanServiceTest extends TestCase
{
    private BanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(BanService::class);
    }

    public function test_clean_user_is_not_banned(): void
    {
        $this->assertFalse($this->service->isBanned('user', '999'));
    }

    public function test_active_ban_blocks_user(): void
    {
        $this->service->add('user', '123', '违规', 60, 1);

        $this->assertTrue($this->service->isBanned('user', '123'));
    }

    public function test_expired_ban_does_not_block(): void
    {
        $ban = $this->service->add('user', '456', '违规', 60, 1);
        // 手动设置为已过期
        $ban->update(['expired_at' => now()->subMinute()]);

        $this->assertFalse($this->service->isBanned('user', '456'));
    }

    public function test_permanent_ban_blocks(): void
    {
        // duration=0 表示永久封禁
        $this->service->add('user', '789', '严重违规', 0, 1);

        $this->assertTrue($this->service->isBanned('user', '789'));
    }

    public function test_add_creates_ban_record(): void
    {
        $ban = $this->service->add('visitor', 'hash-abc', '灌水', 30, 1);

        $this->assertDatabaseHas('app_cmspro_shudong_bans', [
            'id' => $ban->id,
            'target_type' => 'visitor',
            'target_value' => 'hash-abc',
            'status' => 1,
        ]);
    }

    public function test_remove_deactivates_ban(): void
    {
        $ban = $this->service->add('ip', '1.2.3.4', '恶意', 60, 1);

        $this->assertTrue($this->service->remove($ban->id));
        $this->assertFalse($this->service->isBanned('ip', '1.2.3.4'));
    }
}
