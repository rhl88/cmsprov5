<?php

namespace App\Apps\CmsproAistock\Controllers\User;

use App\Apps\CmsproAistock\Models\StockPool;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端-个股池控制器
 */
class StockPoolController extends Controller
{
    public function index()
    {
        return view('aistock::User.stock_pool.index');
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
}
