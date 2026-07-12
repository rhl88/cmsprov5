<?php

namespace App\Apps\CmsproForum\Controllers\User;

use App\Apps\CmsproForum\Models\Favorite;
use App\Apps\CmsproForum\Models\Follow;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\BadgeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MyTopicController extends Controller
{
    /**
     * 我的帖子列表
     */
    public function topics(Request $request)
    {
        $perPage = forum_config('topics_per_page', 20);
        $userId = Auth::id();

        $topics = Topic::with(['category', 'tags'])
            ->where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return view('cmspro.forum::User.topics.index', compact('topics'));
    }

    /**
     * 我的回复列表
     */
    public function replies(Request $request)
    {
        $perPage = forum_config('replies_per_page', 15);
        $userId = Auth::id();

        $replies = Reply::with(['topic', 'topic.category'])
            ->where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return view('cmspro.forum::User.topics.replies', compact('replies'));
    }

    /**
     * 我的收藏列表
     */
    public function favorites(Request $request)
    {
        $perPage = forum_config('topics_per_page', 20);
        $userId = Auth::id();

        $favorites = Favorite::with(['topic.user', 'topic.category', 'topic.tags'])
            ->where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        return view('cmspro.forum::User.topics.favorites', compact('favorites'));
    }

    /**
     * 我的关注列表
     */
    public function follows(Request $request)
    {
        $perPage = forum_config('topics_per_page', 20);
        $userId = Auth::id();

        $follows = Follow::where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($perPage);

        // 按类型分组批量预加载关注目标，避免循环内 N+1 查询
        $userIds = $follows->where('followable_type', 'user')->pluck('followable_id')->all();
        $categoryIds = $follows->where('followable_type', 'category')->pluck('followable_id')->all();
        $tagIds = $follows->where('followable_type', 'tag')->pluck('followable_id')->all();

        $users = !empty($userIds) ? \App\Models\User::whereIn('id', $userIds)->get()->keyBy('id') : collect();
        $categories = !empty($categoryIds) ? \App\Apps\CmsproForum\Models\Category::whereIn('id', $categoryIds)->get()->keyBy('id') : collect();
        $tags = !empty($tagIds) ? \App\Apps\CmsproForum\Models\Tag::whereIn('id', $tagIds)->get()->keyBy('id') : collect();

        $follows->each(function ($follow) use ($users, $categories, $tags) {
            if ($follow->followable_type === 'user') {
                $follow->followable = $users->get($follow->followable_id);
            } elseif ($follow->followable_type === 'category') {
                $follow->followable = $categories->get($follow->followable_id);
            } elseif ($follow->followable_type === 'tag') {
                $follow->followable = $tags->get($follow->followable_id);
            }
        });

        return view('cmspro.forum::User.topics.follows', compact('follows'));
    }

    /**
     * 我的勋章列表
     */
    public function badges()
    {
        $userId = Auth::id();

        $badgeService = new BadgeService();
        $result = $badgeService->getUserBadges($userId);
        $badges = $result['code'] === 0 ? $result['data'] : [];

        return view('cmspro.forum::User.topics.badges', compact('badges'));
    }

    // ========== API 方法（返回 JSON） ==========

    /**
     * 我的帖子列表API
     */
    public function topicList(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);
        $userId = Auth::id();

        $topics = Topic::with(['category', 'tags'])
            ->where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $topics->total(),
            'data' => $topics->items(),
        ]);
    }

    /**
     * 删除我的帖子
     */
    public function destroyTopic($id)
    {
        $userId = Auth::id();
        $topic = Topic::where('id', $id)->where('user_id', $userId)->first();

        if (!$topic) {
            return response()->json(['code' => 1, 'msg' => '帖子不存在或无权删除', 'data' => null]);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($topic) {
            \App\Apps\CmsproForum\Models\TopicTag::where('topic_id', $topic->id)->delete();
            $topic->delete();
        });

        return response()->json(['code' => 0, 'msg' => '删除成功', 'data' => null]);
    }

    /**
     * 我的回复列表API
     */
    public function replyList(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);
        $userId = Auth::id();

        $replies = Reply::with(['topic'])
            ->where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $replies->total(),
            'data' => $replies->items(),
        ]);
    }

    /**
     * 删除我的回复
     */
    public function destroyReply($id)
    {
        $userId = Auth::id();
        $reply = Reply::where('id', $id)->where('user_id', $userId)->first();

        if (!$reply) {
            return response()->json(['code' => 1, 'msg' => '回复不存在或无权删除', 'data' => null]);
        }

        $reply->delete();

        return response()->json(['code' => 0, 'msg' => '删除成功', 'data' => null]);
    }

    /**
     * 我的收藏列表API
     */
    public function favoriteList(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);
        $userId = Auth::id();

        $favorites = Favorite::with(['topic.user', 'topic.category'])
            ->where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        $items = $favorites->items();
        // 补充帖子标题和作者名到每条记录
        foreach ($items as $fav) {
            $fav->topic_title = $fav->topic->title ?? '帖子已删除';
            $fav->author_name = $fav->topic->user->nickname ?? $fav->topic->user->username ?? '';
            $fav->reply_count = $fav->topic->reply_count ?? 0;
        }

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $favorites->total(),
            'data' => $items,
        ]);
    }

    /**
     * 取消收藏
     */
    public function removeFavorite($id)
    {
        $userId = Auth::id();
        $favorite = Favorite::where('id', $id)->where('user_id', $userId)->first();

        if (!$favorite) {
            return response()->json(['code' => 1, 'msg' => '收藏记录不存在', 'data' => null]);
        }

        // 更新帖子收藏计数（防止为负）
        $topic = Topic::find($favorite->topic_id);
        if ($topic && $topic->favorite_count > 0) {
            $topic->decrement('favorite_count');
        }
        $favorite->delete();

        return response()->json(['code' => 0, 'msg' => '取消收藏成功', 'data' => null]);
    }

    /**
     * 我的关注列表API（按类型分组返回）
     */
    public function followList(Request $request)
    {
        $userId = Auth::id();

        $follows = Follow::where('user_id', $userId)
            ->orderBy('create_time', 'desc')
            ->get();

        // 按类型分组并加载关注目标详情
        $users = [];
        $categories = [];
        $tags = [];

        foreach ($follows as $follow) {
            if ($follow->followable_type === 'user') {
                $target = \App\Models\User::find($follow->followable_id);
                if ($target) {
                    $users[] = [
                        'id' => $target->id,
                        'name' => $target->nickname ?? $target->username,
                        'description' => $target->email ?? '',
                    ];
                }
            } elseif ($follow->followable_type === 'category') {
                $target = \App\Apps\CmsproForum\Models\Category::find($follow->followable_id);
                if ($target) {
                    $categories[] = [
                        'id' => $target->id,
                        'name' => $target->name,
                        'description' => $target->description ?? '',
                    ];
                }
            } elseif ($follow->followable_type === 'tag') {
                $target = \App\Apps\CmsproForum\Models\Tag::find($follow->followable_id);
                if ($target) {
                    $tags[] = [
                        'id' => $target->id,
                        'name' => $target->name,
                        'description' => $target->slug ?? '',
                    ];
                }
            }
        }

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $follows->count(),
            'data' => [
                'users' => $users,
                'categories' => $categories,
                'tags' => $tags,
            ],
        ]);
    }

    /**
     * 取消关注
     */
    public function removeFollow($type, $id)
    {
        $userId = Auth::id();
        $follow = Follow::where('user_id', $userId)
            ->where('followable_type', $type)
            ->where('followable_id', $id)
            ->first();

        if (!$follow) {
            return response()->json(['code' => 1, 'msg' => '关注记录不存在', 'data' => null]);
        }

        $follow->delete();

        return response()->json(['code' => 0, 'msg' => '取消关注成功', 'data' => null]);
    }

    /**
     * 我的勋章列表API
     */
    public function badgeList()
    {
        $userId = Auth::id();

        $badgeService = new BadgeService();
        $result = $badgeService->getUserBadges($userId);

        return response()->json($result);
    }
}
