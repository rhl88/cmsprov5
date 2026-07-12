<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Classification;
use App\Apps\CmsproForum\Models\Tag;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\TopicTag;
use App\Apps\CmsproForum\Services\TopicService;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    /**
     * 返回帖子列表页面，支持按版块/状态/关键词筛选
     */
    public function index(Request $request)
    {
        $query = Topic::with(['user', 'category']);

        // 按版块筛选
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        // 按状态筛选
        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        // 按关键词筛选
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('title', 'like', "%{$keyword}%");
        }

        $topics = $query->orderBy('create_time', 'desc')
            ->paginate(20)
            ->appends($request->all());

        $categories = Category::where('status', 1)->orderBy('sort', 'asc')->get();

        return view('cmspro.forum::Admin.topics.index', compact('topics', 'categories'));
    }

    /**
     * 审核帖子（status: approved=通过, hidden=隐藏），调用 Service 统一处理版块计数
     */
    public function audit(Request $request, $id)
    {
        $statusMap = ['approved' => 1, 'hidden' => 2];
        $status = $request->input('status');
        if (!isset($statusMap[$status])) {
            return response()->json(['code' => 1, 'msg' => '无效的审核状态', 'data' => null]);
        }

        $result = app(TopicService::class)->auditTopic((int) $id, $statusMap[$status]);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 切换置顶状态，调用 Service 统一处理
     */
    public function toggleTop($id)
    {
        $topic = Topic::find($id);
        if (!$topic) {
            return response()->json(['code' => 1, 'msg' => '帖子不存在', 'data' => null]);
        }

        $level = $topic->is_top ? 0 : 1;
        $result = app(TopicService::class)->toggleTop((int) $id, $level);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 切换精华状态，调用 Service 统一处理积分触发
     */
    public function toggleEssence($id)
    {
        $result = app(TopicService::class)->toggleEssence((int) $id);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 切换关闭状态，调用 Service 统一处理
     */
    public function toggleClose($id)
    {
        $result = app(TopicService::class)->toggleClose((int) $id);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 删除帖子，调用 Service 级联删除回复和标签，消除数据孤儿
     */
    public function destroy($id)
    {
        $result = app(TopicService::class)->deleteTopic((int) $id, 0);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 帖子列表API（返回JSON，供Layui table使用）
     */
    public function list(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $query = Topic::with(['user', 'category']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }
        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('title', 'like', "%{$keyword}%");
        }

        $topics = $query->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        // 将关联数据展平为 Layui table 列所需的扁平字段
        $items = $topics->items();
        $data = array_map(function ($topic) {
            /** @var Topic $topic */
            return [
                'id' => $topic->id,
                'title' => $topic->title,
                'category_name' => $topic->category?->name ?? '-',
                'author_name' => $topic->user?->nickname ?? $topic->user?->username ?? '-',
                'reply_count' => $topic->reply_count,
                'view_count' => $topic->view_count,
                'is_top' => $topic->is_top,
                'is_essence' => $topic->is_essence,
                'status' => $topic->is_closed ? 'closed' : ($topic->status === 0 ? 'pending' : ($topic->status === 1 ? 'approved' : 'hidden')),
                'created_at' => $topic->create_time ? $topic->create_time->format('Y-m-d H:i:s') : '',
            ];
        }, $items);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $topics->total(),
            'data' => $data,
        ]);
    }

    /**
     * 批量删除帖子
     */
    public function batchDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['code' => 1, 'msg' => '请选择要删除的帖子', 'data' => null]);
        }

        // 删除关联标签
        TopicTag::whereIn('topic_id', $ids)->delete();
        // 删除帖子
        Topic::whereIn('id', $ids)->delete();

        return response()->json(['code' => 0, 'msg' => '批量删除成功', 'data' => null]);
    }

    /**
     * 帖子详情API（供后台编辑弹窗使用）
     */
    public function show($id)
    {
        $topic = Topic::with(['tags'])->find($id);

        if (!$topic) {
            return response()->json(['code' => 1, 'msg' => '帖子不存在', 'data' => null]);
        }

        $data = [
            'id' => $topic->id,
            'title' => $topic->title,
            'content' => $topic->content,
            'category_id' => $topic->category_id,
            'classification_id' => $topic->classification_id,
            'tag_names' => $topic->tags->pluck('name')->implode(','),
        ];

        return response()->json(['code' => 0, 'msg' => '', 'data' => $data]);
    }

    /**
     * 更新帖子（后台管理员编辑）
     */
    public function update(Request $request, $id)
    {
        $topic = Topic::find($id);
        if (!$topic) {
            return response()->json(['code' => 1, 'msg' => '帖子不存在', 'data' => null]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string|min:5',
            'category_id' => 'required|integer|exists:app_cmspro_forum_categories,id',
            'classification_id' => 'nullable|integer|exists:app_cmspro_forum_category_classifications,id',
            'tag_names' => 'nullable|string',
        ], [
            'title.required' => '帖子标题不能为空',
            'title.max' => '帖子标题不能超过200个字符',
            'content.required' => '帖子内容不能为空',
            'content.min' => '帖子内容至少需要5个字符',
            'category_id.required' => '请选择版块',
            'category_id.exists' => '所选版块不存在',
            'classification_id.exists' => '所选分类不存在',
        ]);

        $topicService = app(TopicService::class);
        $result = $topicService->updateTopic($id, 0, $validated, true);

        if ($result['code'] !== 0) {
            return response()->json(['code' => 1, 'msg' => $result['message'], 'data' => null]);
        }

        return response()->json(['code' => 0, 'msg' => '更新成功', 'data' => null]);
    }
}
