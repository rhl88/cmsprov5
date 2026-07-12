<?php

namespace App\Apps\CmsproAistock\Controllers\User;

use App\Apps\CmsproAistock\Models\DailySummary;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端-午盘总结控制器
 */
class SummaryController extends Controller
{
    public function index()
    {
        return view('aistock::User.summaries.index');
    }

    public function list(Request $request)
    {
        $query = DailySummary::published();

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 10);

        $total = $query->count();
        $list = $query->orderBy('summary_date', 'desc')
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
     * 最新午盘总结
     */
    public function latest()
    {
        $summary = DailySummary::published()
            ->orderBy('summary_date', 'desc')
            ->first();

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $summary]);
    }
}
