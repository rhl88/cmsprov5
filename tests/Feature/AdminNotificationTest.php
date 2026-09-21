<?php

namespace Tests\Feature;

use App\Models\AdminNotification;
use App\Models\AdminNotificationRead;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Services\HookManager;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    private HookManager $hooks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hooks = $this->app->make(HookManager::class);
    }

    private function service(): NotificationService
    {
        return $this->app->make(NotificationService::class);
    }

    private function createUser(bool $super = false): AdminUser
    {
        $user = AdminUser::create([
            'username' => 'tester'.mt_rand(1000, 9999),
            'name' => '测试员',
            'password' => 'password',
            'status' => 1,
        ]);
        if ($super) {
            $role = AdminRole::create(['name' => '超管角色', 'code' => 'super_admin', 'status' => 1]);
            $user->roles()->attach($role->id);
        }
        return $user;
    }

    public function test_push_writes_notification_with_defaults(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $row = $this->service()->push(['title' => '有新版本可用']);
        $this->assertDatabaseHas('admin_notifications', [
            'id' => $row['id'],
            'title' => '有新版本可用',
            'level' => 'info',
            'app_id' => null,
        ]);
    }

    public function test_push_requires_title(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service()->push(['content' => '无标题']);
    }

    public function test_push_rejects_invalid_level(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service()->push(['title' => 'x', 'level' => 'hack']);
    }

    public function test_todos_aggregates_and_dedupes_by_key(): void
    {
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) {
            $todos[] = ['key' => 'a.pending', 'title' => 'A待办', 'count' => 2, 'link' => '/a'];
            return $todos;
        });
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) {
            // 重复 key：应被去重（保留先注册者）
            $todos[] = ['key' => 'a.pending', 'title' => 'A重复', 'count' => 99, 'link' => '/a2'];
            // 非法条目：缺 title，应剔除
            $todos[] = ['key' => 'b.pending', 'count' => 1, 'link' => '/b'];
            // 非法条目：count 负数，应剔除
            $todos[] = ['key' => 'c.pending', 'title' => 'C', 'count' => -1, 'link' => '/c'];
            return $todos;
        });
        $todos = $this->service()->todos();
        $this->assertCount(1, $todos);
        $this->assertSame('A待办', $todos[0]['title']);
    }

    public function test_todos_survives_hook_exception(): void
    {
        $this->hooks->registerFilter('admin.notifications.todos', function () {
            throw new \RuntimeException('boom');
        });
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) {
            $todos[] = ['key' => 'a.ok', 'title' => '正常', 'count' => 1, 'link' => '/a'];
            return $todos;
        });
        $todos = $this->service()->todos();
        $this->assertCount(1, $todos);
        $this->assertSame('a.ok', $todos[0]['key']);
    }

    public function test_permission_code_filters_for_normal_admin(): void
    {
        AdminNotification::create(['title' => '公开', 'permission_code' => null, 'level' => 'info']);
        AdminNotification::create(['title' => '受限', 'permission_code' => 'appstore.app.review', 'level' => 'info']);
        $this->actingAs($this->createUser(), 'admin');
        $this->service()->markAllRead(); // 确保无未读干扰（可选）
        $panel = $this->service()->panel();
        $titles = array_column($panel['notifications'], 'title');
        $this->assertContains('公开', $titles);
        $this->assertNotContains('受限', $titles);
    }

    public function test_super_admin_sees_all(): void
    {
        AdminNotification::create(['title' => '受限', 'permission_code' => 'appstore.app.review', 'level' => 'info']);
        $this->actingAs($this->createUser(true), 'admin');
        $panel = $this->service()->panel();
        $this->assertCount(1, $panel['notifications']);
    }

    public function test_mark_read_is_idempotent(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $row = $this->service()->push(['title' => 'N1']);
        $this->service()->markRead((int) $row['id']);
        $this->service()->markRead((int) $row['id']);
        $this->assertSame(1, AdminNotificationRead::count());
        $this->assertSame(0, $this->service()->unreadCount());
    }

    public function test_mark_all_read_covers_all(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $this->service()->push(['title' => 'N1']);
        $this->service()->push(['title' => 'N2', 'permission_code' => 'x.y']); // 权限外不可见也不该被计入
        $this->service()->push(['title' => 'N3']);
        $this->assertSame(2, $this->service()->unreadCount());
        $this->service()->markAllRead();
        $this->assertSame(0, $this->service()->unreadCount());
    }

    public function test_badge_counts_unread_and_todos(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $this->service()->push(['title' => 'N1']);
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) {
            $todos[] = ['key' => 'a.p', 'title' => 'A', 'count' => 3, 'link' => '/a'];
            return $todos;
        });
        $badge = $this->service()->badge();
        $this->assertSame(1, $badge['unread']);
        $this->assertSame(3, $badge['todo_total']);
    }

    public function test_todo_read_excludes_seen_from_badge(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) {
            $todos[] = ['key' => 'cmspro.friendlink.applications', 'title' => '待审核友情链接', 'count' => 3, 'link' => '/admin/cmspro/friendlink/applications'];
            return $todos;
        });

        $this->service()->markTodoRead('cmspro.friendlink.applications', 3);

        // 点击已见 3 条后：徽标不再计入该待办，面板列表也一并隐藏
        $this->assertSame(0, $this->service()->badge()['todo_total']);
        $this->assertCount(0, $this->service()->todos());
    }

    public function test_todo_badge_recovers_on_new_items(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        // 同一钩子重复注册会链式叠加并被 key 去重保留旧值，故用引用闭包变更数量
        $count = 3;
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) use (&$count) {
            $todos[] = ['key' => 'cmspro.friendlink.applications', 'title' => '待审核友情链接', 'count' => $count, 'link' => '/admin/cmspro/friendlink/applications'];
            return $todos;
        });
        $this->service()->markTodoRead('cmspro.friendlink.applications', 3);
        $this->assertSame(0, $this->service()->badge()['todo_total']);

        // 新增 2 条待处理后，徽标按增量恢复提醒
        $count = 5;
        $this->assertSame(2, $this->service()->badge()['todo_total']);
    }

    public function test_todo_seen_converges_when_count_drops(): void
    {
        $user = $this->createUser();
        $this->actingAs($user, 'admin');
        $count = 3;
        $this->hooks->registerFilter('admin.notifications.todos', function ($todos) use (&$count) {
            $todos[] = ['key' => 'a.p', 'title' => 'A', 'count' => $count, 'link' => '/a'];
            return $todos;
        });
        $this->service()->markTodoRead('a.p', 3);

        // 业务被处理（count 3→1）：badge 读取时已见量收敛到当前量，增量归零
        $count = 1;
        $this->assertSame(0, $this->service()->badge()['todo_total']);
        $this->assertDatabaseHas('admin_todo_reads', ['user_id' => $user->id, 'todo_key' => 'a.p', 'seen_count' => 1]);

        // 收敛后新增 1 条（count 1→2）：增量正常提醒
        $count = 2;
        $this->assertSame(1, $this->service()->badge()['todo_total']);
    }

    public function test_delete_removes_notification_and_reads(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $row = $this->service()->push(['title' => 'N1']);
        $this->service()->markRead((int) $row['id']);
        $this->service()->delete((int) $row['id']);
        $this->assertDatabaseMissing('admin_notifications', ['id' => $row['id']]);
        $this->assertDatabaseMissing('admin_notification_reads', ['notification_id' => $row['id']]);
    }

    public function test_uninstalled_app_notifications_are_cleaned(): void
    {
        $this->service()->push(['title' => '应用通知', 'app_id' => 'cmspro.comment']);
        $this->service()->push(['title' => '系统通知']);
        $this->hooks->doAction('app.uninstalled', 'cmspro.comment');
        $this->assertDatabaseMissing('admin_notifications', ['title' => '应用通知']);
        $this->assertDatabaseHas('admin_notifications', ['title' => '系统通知']);
    }

    public function test_paginate_filters_by_is_read(): void
    {
        $this->actingAs($this->createUser(), 'admin');
        $row = $this->service()->push(['title' => '已读的']);
        $this->service()->push(['title' => '未读的']);
        $this->service()->markRead((int) $row['id']);
        $result = $this->service()->paginate(['is_read' => 1]);
        $this->assertCount(1, $result['items']);
        $this->assertSame('已读的', $result['items'][0]['title']);
    }
}
