<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Services\ForumAdminService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class AdminApiController extends Controller
{
    /**
     * 删除帖子
     */
    public function deleteTopic(Request $request, $id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $result = $adminService->adminDeleteTopic((int) $id);
        return response()->json($result);
    }

    /**
     * 移动帖子
     */
    public function moveTopic(Request $request, $id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $validated = $request->validate([
            'category_id' => 'required|integer|exists:app_cmspro_forum_categories,id',
        ], [
            'category_id.required' => '请选择目标版块',
            'category_id.exists' => '目标版块不存在',
        ]);

        $result = $adminService->moveTopic((int) $id, $validated['category_id']);
        return response()->json($result);
    }

    /**
     * 关闭/开启帖子
     */
    public function toggleClose($id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $result = $adminService->toggleClose((int) $id);
        return response()->json($result);
    }

    /**
     * 置顶/取消置顶帖子
     */
    public function toggleTop(Request $request, $id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $validated = $request->validate([
            'level' => 'required|integer|in:0,1,2',
        ], [
            'level.required' => '置顶级别不能为空',
            'level.in' => '无效的置顶级别',
        ]);

        $result = $adminService->toggleTop((int) $id, $validated['level']);
        return response()->json($result);
    }

    /**
     * 加精/取消加精帖子
     */
    public function toggleEssence($id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $result = $adminService->toggleEssence((int) $id);
        return response()->json($result);
    }

    /**
     * 隐藏/取消隐藏帖子
     */
    public function toggleHidden($id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $result = $adminService->toggleHidden((int) $id);
        return response()->json($result);
    }

    /**
     * 禁言用户
     */
    public function banUser(Request $request, $id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'expired_at' => 'nullable|date|after:now',
        ], [
            'reason.required' => '禁言原因不能为空',
            'reason.max' => '禁言原因不能超过500个字符',
            'expired_at.date' => '解封时间格式不正确',
            'expired_at.after' => '解封时间必须晚于当前时间',
        ]);

        $result = $adminService->banUser(
            (int) $id,
            Auth::id(),
            $validated['reason'],
            $validated['expired_at'] ?? null
        );
        return response()->json($result);
    }

    /**
     * 解除禁言
     */
    public function unbanUser($id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $result = $adminService->unbanUser((int) $id);
        return response()->json($result);
    }

    /**
     * 获取用户禁言信息
     */
    public function getUserBanInfo($id)
    {
        $adminService = new ForumAdminService();
        if (!$adminService->isForumAdmin(Auth::id())) {
            return response()->json([
                'code' => 40301,
                'message' => '无权操作，仅论坛管理员可执行此操作',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $result = $adminService->getUserBanInfo((int) $id);
        return response()->json($result);
    }
}
