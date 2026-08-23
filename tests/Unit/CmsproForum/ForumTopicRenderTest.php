<?php

namespace Tests\Unit\CmsproForum;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\View;

/**
 * 帖子详情视图渲染回归测试（Emoji 图标替换后）
 * 直接渲染视图验证 Blade 语法与图标输出，不依赖路由注册
 */
class ForumTopicRenderTest extends ForumTestCase
{
    private User $user;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser();
        $this->category = $this->createCategory();

        // 手动注册论坛视图命名空间（测试环境 ServiceProvider 未加载）
        View::addNamespace('cmspro.forum', base_path('app/Apps/CmsproForum/Views'));

        // 手动加载论坛辅助函数（测试环境 ServiceProvider 未加载）
        if (!function_exists('forum_url')) {
            require_once base_path('app/Apps/CmsproForum/helpers.php');
        }
    }

    public function test_topic_view_renders_with_svg_icons(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'content' => "## 标题\n\n正文",
            'is_closed' => 0,
        ]);
        $this->createReply([
            'topic_id' => $topic->id,
            'user_id' => $this->user->id,
        ]);

        // 直接渲染视图，绕过路由
        $html = View::make('cmspro.forum::Home.topic', [
            'topic' => $topic,
            'replies' => $topic->replies()->paginate(15),
            'isForumAdmin' => false,
            'isLiked' => false,
            'isFavorited' => false,
            'relatedTopics' => collect(),
            'subRepliesPerPage' => 10,
            'forumCategories' => collect([$this->category]),
            'forumTitle' => '社区论坛',
            'forumDescription' => '',
            'forumKeywords' => '',
            'homeMenus' => collect(),
            'signinAppEnabled' => false,
            'signinStatus' => null,
        ])->render();

        // 应包含 SVG 图标
        $this->assertStringContainsString('forum-icon', $html);
        // 不应再出现 Emoji 图标
        $this->assertStringNotContainsString('👍', $html);
        $this->assertStringNotContainsString('💬', $html);
        $this->assertStringNotContainsString('👁', $html);
    }

    public function test_topic_view_renders_closed_icon(): void
    {
        $topic = $this->createTopic([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'content' => '正文',
            'is_closed' => 1,
        ]);

        $html = View::make('cmspro.forum::Home.topic', [
            'topic' => $topic,
            'replies' => $topic->replies()->paginate(15),
            'isForumAdmin' => true,
            'isLiked' => false,
            'isFavorited' => false,
            'relatedTopics' => collect(),
            'subRepliesPerPage' => 10,
            'forumCategories' => collect([$this->category]),
            'forumTitle' => '社区论坛',
            'forumDescription' => '',
            'forumKeywords' => '',
            'homeMenus' => collect(),
            'signinAppEnabled' => false,
            'signinStatus' => null,
        ])->render();

        // 关闭状态应渲染 unlock 图标（三元表达式正确解析）
        $this->assertStringContainsString('forum-icon', $html);
        $this->assertStringContainsString('开启', $html);
    }
}
