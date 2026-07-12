<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Badge;
use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\UserBadge;
use App\Apps\CmsproForum\Services\BadgeService;
use App\Models\User;

/**
 * BadgeService 单元测试
 *
 * 测试清单：
 * - B-SVC-01: 手动颁发勋章
 * - B-SVC-02: 重复颁发同一勋章失败
 * - B-SVC-03: 颁发不存在的勋章失败
 * - B-SVC-04: 颁发给不存在的用户失败
 * - B-SVC-05: 撤销勋章
 * - B-SVC-06: 撤销未拥有的勋章失败
 * - B-SVC-07: 获取用户勋章列表
 * - B-SVC-08: 自动勋章检查 - register条件
 * - B-SVC-09: 自动勋章检查 - topic_count_10条件
 * - B-SVC-10: 自动勋章检查 - best_reply_5条件
 * - B-SVC-11: 自动勋章检查 - like_count_50条件
 * - B-SVC-12: 自动勋章检查 - essence_count_3条件
 * - B-SVC-13: 自动勋章检查 - 跳过已获得的勋章
 * - B-SVC-14: 自动勋章检查 - 未知条件返回false
 */
class BadgeServiceTest extends ForumTestCase
{
    private BadgeService $service;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BadgeService;
        $this->user = $this->createUser();
    }

    private function createBadge(array $overrides = []): Badge
    {
        return Badge::create(array_merge([
            'name' => '测试勋章' . uniqid(),
            'description' => '测试勋章描述',
            'icon' => 'test-icon',
            'type' => 'manual',
            'condition' => null,
        ], $overrides));
    }

    // B-SVC-01: 手动颁发勋章
    public function test_grant_badge(): void
    {
        $badge = $this->createBadge();

        $result = $this->service->grantBadge($this->user->id, $badge->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('勋章颁发成功', $result['message']);
        $this->assertDatabaseHas('app_cmspro_forum_user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $badge->id,
        ]);
    }

    // B-SVC-02: 重复颁发同一勋章失败
    public function test_grant_duplicate_badge_fails(): void
    {
        $badge = $this->createBadge();
        UserBadge::create(['user_id' => $this->user->id, 'badge_id' => $badge->id]);

        $result = $this->service->grantBadge($this->user->id, $badge->id);

        $this->assertEquals(40001, $result['code']);
        $this->assertEquals('该用户已拥有此勋章', $result['message']);
    }

    // B-SVC-03: 颁发不存在的勋章失败
    public function test_grant_nonexistent_badge_fails(): void
    {
        $result = $this->service->grantBadge($this->user->id, 99999);

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('勋章不存在', $result['message']);
    }

    // B-SVC-04: 颁发给不存在的用户失败
    public function test_grant_to_nonexistent_user_fails(): void
    {
        $badge = $this->createBadge();

        $result = $this->service->grantBadge(99999, $badge->id);

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('用户不存在', $result['message']);
    }

    // B-SVC-05: 撤销勋章
    public function test_revoke_badge(): void
    {
        $badge = $this->createBadge();
        UserBadge::create(['user_id' => $this->user->id, 'badge_id' => $badge->id]);

        $result = $this->service->revokeBadge($this->user->id, $badge->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('勋章已撤销', $result['message']);
        $this->assertDatabaseMissing('app_cmspro_forum_user_badges', [
            'user_id' => $this->user->id,
            'badge_id' => $badge->id,
        ]);
    }

    // B-SVC-06: 撤销未拥有的勋章失败
    public function test_revoke_unowned_badge_fails(): void
    {
        $badge = $this->createBadge();

        $result = $this->service->revokeBadge($this->user->id, $badge->id);

        $this->assertEquals(40401, $result['code']);
        $this->assertEquals('用户未拥有此勋章', $result['message']);
    }

    // B-SVC-07: 获取用户勋章列表
    public function test_get_user_badges(): void
    {
        $badge1 = $this->createBadge(['name' => '勋章A']);
        $badge2 = $this->createBadge(['name' => '勋章B']);
        UserBadge::create(['user_id' => $this->user->id, 'badge_id' => $badge1->id]);
        UserBadge::create(['user_id' => $this->user->id, 'badge_id' => $badge2->id]);

        $result = $this->service->getUserBadges($this->user->id);

        $this->assertEquals(0, $result['code']);
        $this->assertCount(2, $result['data']);
    }

    // B-SVC-08: 自动勋章检查 - register条件
    public function test_check_and_award_register_badge(): void
    {
        $badge = $this->createBadge([
            'type' => 'auto',
            'condition' => 'register',
        ]);

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(1, $result['data']['awarded_count']);
        $this->assertContains($badge->name, $result['data']['awarded_badges']);
    }

    // B-SVC-09: 自动勋章检查 - topic_count_10条件
    public function test_check_and_award_topic_count_badge(): void
    {
        $this->createBadge([
            'type' => 'auto',
            'condition' => 'topic_count_10',
        ]);
        $category = $this->createCategory();

        // 创建10个帖子
        for ($i = 0; $i < 10; $i++) {
            $this->createTopic([
                'user_id' => $this->user->id,
                'category_id' => $category->id,
                'status' => 1,
            ]);
        }

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(1, $result['data']['awarded_count']);
    }

    // B-SVC-09b: 发帖数不足时不授予
    public function test_check_and_award_topic_count_insufficient(): void
    {
        $this->createBadge([
            'type' => 'auto',
            'condition' => 'topic_count_10',
        ]);
        $category = $this->createCategory();

        // 只创建5个帖子
        for ($i = 0; $i < 5; $i++) {
            $this->createTopic([
                'user_id' => $this->user->id,
                'category_id' => $category->id,
                'status' => 1,
            ]);
        }

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(0, $result['data']['awarded_count']);
    }

    // B-SVC-10: 自动勋章检查 - best_reply_5条件
    public function test_check_and_award_best_reply_badge(): void
    {
        $this->createBadge([
            'type' => 'auto',
            'condition' => 'best_reply_5',
        ]);
        $category = $this->createCategory();

        for ($i = 0; $i < 5; $i++) {
            $topic = $this->createTopic([
                'user_id' => $this->user->id,
                'category_id' => $category->id,
            ]);
            $this->createReply([
                'topic_id' => $topic->id,
                'user_id' => $this->user->id,
                'is_best' => 1,
                'status' => 1,
            ]);
        }

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(1, $result['data']['awarded_count']);
    }

    // B-SVC-11: 自动勋章检查 - like_count_50条件
    public function test_check_and_award_like_count_badge(): void
    {
        $this->createBadge([
            'type' => 'auto',
            'condition' => 'like_count_50',
        ]);
        $category = $this->createCategory();

        // 创建一个帖子，like_count=50
        $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
            'like_count' => 50,
        ]);

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(1, $result['data']['awarded_count']);
    }

    // B-SVC-12: 自动勋章检查 - essence_count_3条件
    public function test_check_and_award_essence_count_badge(): void
    {
        $this->createBadge([
            'type' => 'auto',
            'condition' => 'essence_count_3',
        ]);
        $category = $this->createCategory();

        for ($i = 0; $i < 3; $i++) {
            $this->createTopic([
                'user_id' => $this->user->id,
                'category_id' => $category->id,
                'is_essence' => 1,
                'status' => 1,
            ]);
        }

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(1, $result['data']['awarded_count']);
    }

    // B-SVC-13: 自动勋章检查 - 跳过已获得的勋章
    public function test_check_and_award_skips_existing_badges(): void
    {
        $badge = $this->createBadge([
            'type' => 'auto',
            'condition' => 'register',
        ]);
        // 已拥有
        UserBadge::create(['user_id' => $this->user->id, 'badge_id' => $badge->id]);

        $result = $this->service->checkAndAward($this->user->id);

        $this->assertEquals(0, $result['data']['awarded_count']);
    }

    // B-SVC-14: 自动勋章检查 - 未知条件返回false
    public function test_check_condition_unknown_returns_false(): void
    {
        $result = $this->service->checkCondition('unknown_condition', $this->user->id);

        $this->assertFalse($result);
    }
}
