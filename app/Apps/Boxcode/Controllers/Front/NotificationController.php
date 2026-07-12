<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NotificationController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function index(Request $request)
    {
        return view('boxcode::front.notifications');
    }

    public function list(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $params = $request->only(['type', 'page', 'limit']);
        $params['user_id'] = $user->id;
        return response()->json($this->notificationService->getList($params));
    }

    public function read($id)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        return response()->json($this->notificationService->markAsRead($id, $user->id));
    }

    public function readAll()
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        return response()->json($this->notificationService->markAllAsRead($user->id));
    }

    public function unreadCount()
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $count = $this->notificationService->getUnreadCount($user->id);
        return response()->json(['code' => 0, 'msg' => 'success', 'data' => ['count' => $count]]);
    }
}
