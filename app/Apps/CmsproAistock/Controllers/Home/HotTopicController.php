<?php

namespace App\Apps\CmsproAistock\Controllers\Home;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 前端-热点排行控制器（公开访问）
 */
class HotTopicController extends Controller
{
    public function index()
    {
        return view('aistock::Home.hot_topics.index');
    }

    /**
     * 公开热点排行API（仅返回前20条）
     */
    public function list(Request $request)
    {
        $date = $request->input('analysis_date', now()->format('Y-m-d'));

        $list = HotTopic::where('status', 1)
            ->where('analysis_date', $date)
            ->orderBy('rank', 'asc')
            ->limit(20)
            ->get(['id', 'title', 'concept', 'heat_score', 'rank', 'analysis_date']);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $list,
        ]);
    }
}
