<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\StockPool;
use App\Apps\CmsproAistock\Services\StockPoolService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 个股池管理控制器
 */
class StockPoolController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.stock_pool.index');
    }

    public function list(Request $request)
    {
        $query = StockPool::inPool();

        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('stock_code', 'like', "%{$keyword}%")
                    ->orWhere('stock_name', 'like', "%{$keyword}%");
            });
        }
        if ($concept = $request->input('concept')) {
            $query->where('concept', 'like', "%{$concept}%");
        }
        if ($source = $request->input('source')) {
            $query->where('source', $source);
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('heat_score', 'desc')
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
     * 手动添加个股
     */
    public function add(Request $request)
    {
        $request->validate([
            'stock_code' => 'required|string|max:10',
            'stock_name' => 'required|string|max:50',
            'concept' => 'nullable|string|max:100',
            'ai_reason' => 'nullable|string',
        ]);

        try {
            $service = app(StockPoolService::class);
            $result = $service->addManual(
                $request->input('stock_code'),
                $request->input('stock_name'),
                $request->input('concept', ''),
                $request->input('ai_reason', '')
            );

            if ($result) {
                return response()->json(['code' => 0, 'message' => '添加成功']);
            }
            return response()->json(['code' => 400, 'message' => '该个股已在池中'], 400);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 移出个股
     */
    public function remove($id)
    {
        try {
            $service = app(StockPoolService::class);
            $result = $service->remove((int) $id);

            if ($result) {
                return response()->json(['code' => 0, 'message' => '移出成功']);
            }
            return response()->json(['code' => 404, 'message' => '个股不存在'], 404);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 刷新个股池（AI重新筛选）
     */
    public function refresh()
    {
        try {
            $service = app(StockPoolService::class);
            $stats = $service->updatePool();

            return response()->json([
                'code' => 0,
                'message' => sprintf('刷新完成：新增 %d，移出 %d', $stats['added'], $stats['removed']),
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '刷新失败：' . $e->getMessage()], 400);
        }
    }

    /**
     * 切换监控状态
     */
    public function toggleMonitoring(Request $request, $id)
    {
        $stock = StockPool::find($id);
        if (!$stock) {
            return response()->json(['code' => 404, 'message' => '个股不存在'], 404);
        }

        $stock->update(['is_monitoring' => $stock->is_monitoring ? 0 : 1]);
        return response()->json(['code' => 0, 'message' => '更新成功']);
    }
}
