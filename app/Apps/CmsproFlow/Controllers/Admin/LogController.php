<?php

namespace App\Apps\CmsproFlow\Controllers\Admin;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 工作流后台管理：执行日志
 *
 * 提供执行日志查询、详情查看、删除与按流程清空。
 */
class LogController extends Controller
{
    /**
     * 日志列表页面
     */
    public function index()
    {
        return view('cmspro.flow::admin.log.index');
    }

    /**
     * 日志列表数据 API
     */
    public function list(Request $request)
    {
        $query = FlowLog::query()->with('flow:id,name');

        if ($request->filled('flow_id')) {
            $query->where('flow_id', (int) $request->input('flow_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }
        if ($request->filled('run_mode')) {
            $query->where('run_mode', (int) $request->input('run_mode'));
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('create_time', [
                $request->input('start_date') . ' 00:00:00',
                $request->input('end_date') . ' 23:59:59',
            ]);
        }

        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'list' => $list,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ]);
    }

    /**
     * 日志详情 API
     */
    public function detail(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $log = FlowLog::with('flow:id,name')->find($id);
        if (!$log) {
            return response()->json(['code' => 1, 'message' => '日志不存在']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $log,
        ]);
    }

    /**
     * 删除单条日志
     */
    public function delete(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        FlowLog::where('id', $id)->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 清空指定流程的日志（不传 flow_id 时清空全部）
     */
    public function clear(Request $request)
    {
        $flowId = (int) $request->input('flow_id', 0);

        if ($flowId > 0) {
            FlowLog::where('flow_id', $flowId)->delete();
            $msg = '已清空该流程的日志';
        } else {
            FlowLog::query()->delete();
            $msg = '已清空全部日志';
        }

        return response()->json(['code' => 0, 'message' => $msg]);
    }
}
