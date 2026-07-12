<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\Alert;
use App\Apps\CmsproAistock\Services\AlertService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 异动消息管理控制器
 */
class AlertController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.alerts.index');
    }

    public function list(Request $request)
    {
        $query = Alert::query();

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
     * 标记已读
     */
    public function markRead($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return response()->json(['code' => 404, 'message' => '消息不存在'], 404);
        }

        $alert->update(['is_read' => 1]);
        return response()->json(['code' => 0, 'message' => '标记成功']);
    }

    /**
     * 全部标记已读
     */
    public function markAllRead()
    {
        Alert::unread()->update(['is_read' => 1]);
        return response()->json(['code' => 0, 'message' => '全部标记已读']);
    }

    /**
     * 手动添加异动消息（全局，所有用户可见）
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
            'user_id'     => 0,
            'source'      => Alert::SOURCE_ADMIN,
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

    /**
     * 手动触发异动监控
     */
    public function trigger()
    {
        try {
            $service = app(AlertService::class);
            $stats = $service->monitor();

            return response()->json([
                'code' => 0,
                'message' => sprintf('监控完成：监控 %d 只，新增异动 %d 条', $stats['monitored'], $stats['alerts']),
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '监控失败：' . $e->getMessage()], 400);
        }
    }
}
