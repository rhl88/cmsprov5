<?php

namespace App\Apps\CmsproAistock\Controllers\User;

use App\Apps\CmsproAistock\Models\HotTopic;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端-热点排名控制器
 */
class HotTopicController extends Controller
{
    public function index()
    {
        return view('aistock::User.hot_topics.index');
    }

    public function list(Request $request)
    {
        $query = HotTopic::where('status', 1);

        if ($date = $request->input('analysis_date')) {
            $query->where('analysis_date', $date);
        } else {
            $query->where('analysis_date', now()->format('Y-m-d'));
        }
        if ($concept = $request->input('concept')) {
            $query->where('concept', 'like', "%{$concept}%");
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('rank', 'asc')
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
