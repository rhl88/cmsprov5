<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\Badge;
use App\Apps\CmsproForum\Models\UserBadge;
use App\Models\User;
use Illuminate\Http\Request;

class BadgeController extends Controller
{
    /**
     * 返回勋章列表页面
     */
    public function index()
    {
        $badges = Badge::withCount('userBadges')->orderBy('create_time', 'desc')->paginate(20);

        return view('cmspro.forum::Admin.badges.index', compact('badges'));
    }

    /**
     * 返回创建勋章表单页面
     */
    public function create()
    {
        return view('cmspro.forum::Admin.badges.form');
    }

    /**
     * 创建勋章
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:30',
            'description' => 'nullable|string|max:255',
            'icon' => 'required|string|max:100',
            'type' => 'required|string|in:auto,manual',
            'condition' => 'nullable|string|max:100',
        ], [
            'name.required' => '勋章名称不能为空',
            'icon.required' => '勋章图标不能为空',
            'type.required' => '勋章类型不能为空',
            'type.in' => '无效的勋章类型',
        ]);

        $badge = Badge::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'icon' => $validated['icon'],
            'type' => $validated['type'],
            'condition' => $validated['condition'] ?? null,
        ]);

        return response()->json(['code' => 0, 'msg' => '勋章创建成功', 'data' => $badge]);
    }

    /**
     * 返回编辑勋章表单页面
     */
    public function edit($id)
    {
        $badge = Badge::findOrFail($id);

        return view('cmspro.forum::Admin.badges.form', compact('badge'));
    }

    /**
     * 获取单个勋章详情
     */
    public function show($id)
    {
        $badge = Badge::findOrFail($id);
        return response()->json(['code' => 0, 'msg' => '', 'data' => $badge]);
    }

    /**
     * 更新勋章
     */
    public function update(Request $request, $id)
    {
        $badge = Badge::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:30',
            'description' => 'nullable|string|max:255',
            'icon' => 'required|string|max:100',
            'type' => 'required|string|in:auto,manual',
            'condition' => 'nullable|string|max:100',
        ], [
            'name.required' => '勋章名称不能为空',
            'icon.required' => '勋章图标不能为空',
            'type.required' => '勋章类型不能为空',
            'type.in' => '无效的勋章类型',
        ]);

        $badge->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? '',
            'icon' => $validated['icon'],
            'type' => $validated['type'],
            'condition' => $validated['condition'] ?? null,
        ]);

        return response()->json(['code' => 0, 'msg' => '勋章更新成功', 'data' => $badge]);
    }

    /**
     * 删除勋章
     */
    public function destroy($id)
    {
        $badge = Badge::findOrFail($id);

        // 删除用户与勋章的关联
        UserBadge::where('badge_id', $badge->id)->delete();

        $badge->delete();

        return response()->json(['code' => 0, 'msg' => '勋章删除成功', 'data' => null]);
    }

    /**
     * 手动颁发勋章（user_id + badge_id）
     */
    public function grant(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'badge_id' => 'required|integer',
        ], [
            'user_id.required' => '用户ID不能为空',
            'badge_id.required' => '勋章ID不能为空',
        ]);

        $user = User::find($validated['user_id']);
        if (!$user) {
            return response()->json(['code' => 1, 'msg' => '用户不存在', 'data' => null]);
        }

        $badge = Badge::find($validated['badge_id']);
        if (!$badge) {
            return response()->json(['code' => 1, 'msg' => '勋章不存在', 'data' => null]);
        }

        if (UserBadge::where('user_id', $validated['user_id'])->where('badge_id', $validated['badge_id'])->exists()) {
            return response()->json(['code' => 1, 'msg' => '该用户已拥有此勋章', 'data' => null]);
        }

        UserBadge::create([
            'user_id' => $validated['user_id'],
            'badge_id' => $validated['badge_id'],
        ]);

        return response()->json(['code' => 0, 'msg' => '勋章颁发成功', 'data' => null]);
    }

    /**
     * 撤销勋章（user_id + badge_id）
     */
    public function revoke(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'badge_id' => 'required|integer',
        ], [
            'user_id.required' => '用户ID不能为空',
            'badge_id.required' => '勋章ID不能为空',
        ]);

        $userBadge = UserBadge::where('user_id', $validated['user_id'])
            ->where('badge_id', $validated['badge_id'])
            ->first();

        if (!$userBadge) {
            return response()->json(['code' => 1, 'msg' => '用户未拥有此勋章', 'data' => null]);
        }

        $userBadge->delete();

        return response()->json(['code' => 0, 'msg' => '勋章已撤销', 'data' => null]);
    }

    /**
     * 勋章列表API（返回JSON，供Layui table使用）
     */
    public function list(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $query = Badge::withCount('userBadges');

        if ($request->filled('keyword')) {
            $query->where('name', 'like', '%' . $request->input('keyword') . '%');
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        $badges = $query->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $badges->total(),
            'data' => $badges->items(),
        ]);
    }
}
