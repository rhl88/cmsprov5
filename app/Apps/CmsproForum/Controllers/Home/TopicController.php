<?php

namespace App\Apps\CmsproForum\Controllers\Home;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Tag;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\ForumAdminService;
use App\Apps\CmsproForum\Services\TopicService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class TopicController extends Controller
{
    protected $topicService;

    public function __construct(TopicService $topicService)
    {
        $this->topicService = $topicService;
    }

    /**
     * 帖子详情页：含回复列表、标签、侧边栏
     */
    public function show($id)
    {
        $repliesPerPage = forum_config('replies_per_page', 15);
        $subRepliesPerPage = forum_config('sub_replies_per_page', 10);

        // 当前用户是否为管理员
        $isForumAdmin = false;
        $userId = Auth::id();
        if ($userId) {
            $adminService = new ForumAdminService();
            $isForumAdmin = $adminService->isForumAdmin($userId);
        }

        $topic = Topic::with(['user', 'category', 'tags', 'lastReplyUser'])
            ->when($userId, function ($q) use ($userId) {
                $q->where(function ($q2) use ($userId) {
                    $q2->where('status', 1)
                       ->orWhere('user_id', $userId);
                });
            }, function ($q) {
                $q->where('status', 1);
            })
            ->when(!$isForumAdmin, function ($q) { $q->where('is_hidden', 0); })
            ->findOrFail($id);

        // 浏览数+1
        $topic->increment('view_count');

        // 回复列表（含楼中楼），已登录用户可看到自己的待审核回复
        $repliesQuery = $topic->replies()
            ->with(['user', 'children' => function ($q) {
                $q->with(['user', 'parent.user'])->where('status', 1)->orderBy('create_time', 'asc');
            }])
            ->where('parent_id', 0);
        if ($userId) {
            $repliesQuery->where(function ($q) use ($userId) {
                $q->where('status', 1)
                  ->orWhere('user_id', $userId);
            });
        } else {
            $repliesQuery->where('status', 1);
        }
        $replies = $repliesQuery->orderBy('create_time', 'asc')
            ->paginate($repliesPerPage);

        // 侧边栏：相关帖子（同版块）
        $relatedTopics = Topic::with(['user'])
            ->where('category_id', $topic->category_id)
            ->where('id', '!=', $topic->id)
            ->where('status', 1)
            ->where('is_hidden', 0)
            ->orderBy('view_count', 'desc')
            ->limit(10)
            ->get();

        // 当前用户是否已点赞/收藏（防御性处理：表不存在时降级为 false）
        $isLiked = false;
        $isFavorited = false;
        if ($userId) {
            try {
                $isLiked = $topic->likes()->where('user_id', $userId)->exists();
            } catch (\Throwable $e) {
                // likes 表不存在时忽略，默认未点赞
            }
            try {
                $isFavorited = $topic->favorites()->where('user_id', $userId)->exists();
            } catch (\Throwable $e) {
                // favorites 表不存在时忽略，默认未收藏
            }
        }

        return view('cmspro.forum::Home.topic', compact(
            'topic',
            'replies',
            'relatedTopics',
            'isLiked',
            'isFavorited',
            'isForumAdmin',
            'subRepliesPerPage'
        ));
    }

    /**
     * 发帖页面：含版块选择和标签，支持通过 ?category_id=3 预选版块
     */
    public function create(Request $request)
    {
        if (!Auth::check()) {
            $request->session()->put('url.intended', $request->fullUrl());
            return redirect()->route('forum.login')->with('error', '请先登录后再发帖');
        }

        $categories = Category::where('status', 1)
            ->where('parent_id', 0)
            ->with(['children' => function ($query) {
                $query->where('status', 1)->orderBy('sort');
            }])
            ->orderBy('sort')
            ->get();

        // 通过 URL 参数预选版块时，查询版块信息供面包屑和表单使用
        $selectedCategory = null;
        if ($request->filled('category_id')) {
            $selectedCategory = Category::find($request->input('category_id'));
        }

        $tags = Tag::orderBy('topic_count', 'desc')->limit(50)->get();

        $allowReward = forum_config('allow_reward', true) === '1' || forum_config('allow_reward', true) === true;

        return view('cmspro.forum::Home.create', compact(
            'categories',
            'tags',
            'selectedCategory',
            'allowReward'
        ));
    }

    /**
     * 提交帖子：验证 title/content/category_id 必填，成功后跳转帖子详情
     */
    public function store(Request $request)
    {
        if (!Auth::check()) {
            $request->session()->put('url.intended', route('forum.topic.create'));
            return redirect()->route('forum.login')->with('error', '请先登录后再发帖');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string|min:5',
            'category_id' => 'required|integer|exists:app_cmspro_forum_categories,id',
            'classification_id' => 'nullable|integer|exists:app_cmspro_forum_category_classifications,id',
            'tag_names' => 'nullable|string',
            'reward_points' => 'nullable|integer|min:0',
        ], [
            'title.required' => '帖子标题不能为空',
            'title.max' => '帖子标题不能超过200个字符',
            'content.required' => '帖子内容不能为空',
            'content.min' => '帖子内容至少需要5个字符',
            'content.string' => '帖子内容格式不正确',
            'category_id.required' => '请选择版块',
            'category_id.exists' => '所选版块不存在',
            'reward_points.integer' => '悬赏积分必须为整数',
            'reward_points.min' => '悬赏积分不能小于0',
        ]);

        $result = $this->topicService->createTopic(Auth::id(), array_merge($validated, [
            'ip' => $request->ip(),
        ]));

        if ($result['code'] !== 0) {
            return back()->withInput()->withErrors(['msg' => $result['message']]);
        }

        $topic = $result['data'];

        return redirect()->route('forum.topic.show', $topic->id)
            ->with('success', $result['message']);
    }

    /**
     * 编辑帖子页面（作者或管理员）
     */
    public function edit($id)
    {
        if (!Auth::check()) {
            $request = request();
            $request->session()->put('url.intended', $request->fullUrl());
            return redirect()->route('forum.login')->with('error', '请先登录后再编辑帖子');
        }

        $topic = Topic::with(['category', 'tags'])->findOrFail($id);

        // 作者或论坛管理员可编辑
        $isOwner = ($topic->user_id === Auth::id());
        $isForumAdmin = false;
        if (!$isOwner && Auth::check()) {
            $adminService = new ForumAdminService();
            $isForumAdmin = $adminService->isForumAdmin(Auth::id());
        }
        if (!$isOwner && !$isForumAdmin) {
            abort(403, '无权编辑此帖子');
        }

        $categories = Category::where('status', 1)
            ->where('parent_id', 0)
            ->with(['children' => function ($query) {
                $query->where('status', 1)->orderBy('sort');
            }])
            ->orderBy('sort')
            ->get();

        $tags = Tag::orderBy('topic_count', 'desc')->limit(50)->get();
        $selectedTagNames = $topic->tags->pluck('name')->toArray();
        $allowReward = forum_config('allow_reward', true) === '1' || forum_config('allow_reward', true) === true;

        return view('cmspro.forum::Home.edit', compact(
            'topic',
            'categories',
            'tags',
            'selectedTagNames',
            'allowReward'
        ));
    }

    /**
     * 更新帖子
     */
    public function update(Request $request, $id)
    {
        if (!Auth::check()) {
            $request->session()->put('url.intended', route('forum.topic.edit', $id));
            return redirect()->route('forum.login')->with('error', '请先登录后再编辑帖子');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string|min:5',
            'category_id' => 'required|integer|exists:app_cmspro_forum_categories,id',
            'classification_id' => 'nullable|integer|exists:app_cmspro_forum_category_classifications,id',
            'tag_names' => 'nullable|string',
            'reward_points' => 'nullable|integer|min:0',
        ], [
            'title.required' => '帖子标题不能为空',
            'title.max' => '帖子标题不能超过200个字符',
            'content.required' => '帖子内容不能为空',
            'content.min' => '帖子内容至少需要5个字符',
            'content.string' => '帖子内容格式不正确',
            'category_id.required' => '请选择版块',
            'category_id.exists' => '所选版块不存在',
            'reward_points.integer' => '悬赏积分必须为整数',
            'reward_points.min' => '悬赏积分不能小于0',
        ]);

        $result = $this->topicService->updateTopic($id, Auth::id(), $validated);

        if ($result['code'] !== 0) {
            return back()->withInput()->withErrors(['msg' => $result['message']]);
        }

        return redirect()->route('forum.topic.show', $id)
            ->with('success', $result['message']);
    }
}
