<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 后台通知中心 API。
 */
class NotificationController extends Controller
{
    public function __construct(protected NotificationService $notifications)
    {
    }

    /**
     * 顶栏徽标：未读数 + 待办总数。
     */
    public function badge(): JsonResponse
    {
        return response()->json(ApiResponse::success($this->notifications->badge()));
    }

    /**
     * 下拉面板数据。
     */
    public function panel(): JsonResponse
    {
        return response()->json(ApiResponse::success($this->notifications->panel()));
    }

    /**
     * 通知中心页分页列表。
     */
    public function index(Request $request): JsonResponse
    {
        $data = $this->notifications->paginate($request->only(['level', 'is_read', 'source', 'page', 'per_page']));

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 标记单条已读。
     */
    public function read(string $id): JsonResponse
    {
        $this->notifications->markRead((int) $id);

        return response()->json(ApiResponse::success(null, '已读'));
    }

    /**
     * 标记待办条目已读：记录点击时已见的数量，徽标改为按增量提醒。
     */
    public function todoRead(Request $request): JsonResponse
    {
        $key = (string) $request->input('key', '');
        $count = (int) $request->input('count', 0);
        if ($key === '') {
            return response()->json(ApiResponse::error(40001, '待办标识不能为空'));
        }

        $this->notifications->markTodoRead($key, $count);

        return response()->json(ApiResponse::success(null, '已读'));
    }

    /**
     * 全部已读。
     */
    public function readAll(): JsonResponse
    {
        $this->notifications->markAllRead();

        return response()->json(ApiResponse::success(null, '全部已读'));
    }

    /**
     * 删除单条通知。
     */
    public function destroy(string $id): JsonResponse
    {
        $this->notifications->delete((int) $id);

        return response()->json(ApiResponse::success(null, '已删除'));
    }
}
