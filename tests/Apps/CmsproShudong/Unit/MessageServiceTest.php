<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Services\MessageService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-私信服务单元测试
 * 验证会话发起/去重、消息发送、已读标记、会话列表查询 5 个场景
 */
class MessageServiceTest extends TestCase
{
    private MessageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MessageService::class);
    }

    /**
     * 场景 1：发起会话，双方哈希按字典序排序存储
     * hashA < hashB，应存储为 participant1_hash=hashA, participant2_hash=hashB
     */
    public function test_start_conversation_creates_with_sorted_hashes(): void
    {
        $conv = $this->service->startConversation('hashA', 'hashB');
        $this->assertEquals('hashA', $conv->participant1_hash);
        $this->assertEquals('hashB', $conv->participant2_hash);
    }

    /**
     * 场景 2：重复发起会话返回同一记录
     * 反向顺序传入（hashB, hashA）应命中已存在会话，不重建
     */
    public function test_start_conversation_returns_existing_on_duplicate(): void
    {
        $conv1 = $this->service->startConversation('hashA', 'hashB');
        $conv2 = $this->service->startConversation('hashB', 'hashA');
        $this->assertEquals($conv1->id, $conv2->id);
    }

    /**
     * 场景 3：发送消息，创建消息记录并更新会话最后消息信息
     */
    public function test_send_message_creates_message_and_updates_conversation(): void
    {
        $conv = $this->service->startConversation('hashA', 'hashB');
        $msg = $this->service->sendMessage($conv->id, 'hashA', '你好');

        $this->assertDatabaseHas('app_cmspro_shudong_messages', [
            'id' => $msg->id,
            'content' => '你好',
        ]);

        $conv->refresh();
        $this->assertEquals($msg->id, $conv->last_message_id);
        $this->assertNotNull($conv->last_message_at);
    }

    /**
     * 场景 4：标记已读，hashA 发送 2 条消息，hashB 标记已读应影响 2 条
     */
    public function test_mark_read_updates_unread_messages(): void
    {
        $conv = $this->service->startConversation('hashA', 'hashB');
        $this->service->sendMessage($conv->id, 'hashA', '消息1');
        $this->service->sendMessage($conv->id, 'hashA', '消息2');

        $count = $this->service->markRead($conv->id, 'hashB');
        $this->assertEquals(2, $count);
    }

    /**
     * 场景 5：查询用户会话列表，hashA 参与 2 个会话
     */
    public function test_get_user_conversations(): void
    {
        $this->service->startConversation('hashA', 'hashB');
        $this->service->startConversation('hashA', 'hashC');

        $convs = $this->service->getUserConversations('hashA');
        $this->assertCount(2, $convs->items());
    }
}
