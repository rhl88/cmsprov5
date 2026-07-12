<?php

namespace App\Apps\CmsproAistock\Controllers\User;

use App\Apps\CmsproAistock\Models\Alert;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 用户端-异动消息控制器
 */
class AlertController extends Controller
{
    public function index()
    {
        return view('aistock::User.alerts.index');
    }

    public function list(Request $request)
    {
        $userId = Auth::id();
        $query = Alert::visibleToUser($userId);

        if ($stockCode = $request->input('stock_code')) {
            $query->where('stock_code', 'like', "%{$stockCode}%");
        }
        if ($alertType = $request->input('alert_type')) {
            $query->where('alert_type', $alertType);
        }
        if ($alertLevel = $request->input('alert_level')) {
            $query->where('alert_level', $alertLevel);
        }
        if ($isRead = $request->input('is_read')) {
            $query->where('is_read', $isRead);
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('alert_time', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'count' => $total,
            'data' => $list,
        ]);
    }

    /**
     * 未读异动数量（全局 + 自己的私有）
     */
    public function unreadCount()
    {
        $userId = Auth::id();
        $count = Alert::visibleToUser($userId)->unread()->count();
        return response()->json(['code' => 0, 'message' => 'success', 'data' => ['count' => $count]]);
    }

    /**
     * 标记已读
     */
    public function markRead($id)
    {
        $userId = Auth::id();
        $alert = Alert::visibleToUser($userId)->find($id);
        if (!$alert) {
            return response()->json(['code' => 404, 'message' => '消息不存在'], 404);
        }

        $alert->update(['is_read' => 1]);
        return response()->json(['code' => 0, 'message' => '标记成功']);
    }

    /**
     * 用户手动添加异动消息（仅自己可见）
     */
    public function store(Request $request)
    {
        $request->validate([
            'stock_code' => 'required|string|max:10',
            'stock_name' => 'required|string|max:50',
            'alert_type' => 'required|integer|in:1,2,3,4,5,6',
            'title'      => 'required|string|max:200',
            'content'    => 'nullable|string',
            'alert_level' => 'required|integer|in:1,2,3',
            'alert_time' => 'required|date',
        ]);

        Alert::create([
            'user_id'     => Auth::id(),
            'source'      => Alert::SOURCE_USER,
            'stock_code'  => $request->input('stock_code'),
            'stock_name'  => $request->input('stock_name'),
            'alert_type'  => $request->input('alert_type'),
            'title'       => $request->input('title'),
            'content'     => $request->input('content', ''),
            'alert_level' => $request->input('alert_level'),
            'is_read'     => 0,
            'alert_time'  => $request->input('alert_time'),
        ]);

        return response()->json(['code' => 0, 'message' => '添加成功']);
    }
}
