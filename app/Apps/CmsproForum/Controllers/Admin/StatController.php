<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\ForumStat;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatController extends Controller
{
    /**
     * 返回统计面板页面，传入概览数据和最近30天趋势
     */
    public function index()
    {
        $today = now()->toDateString();

        // 概览数据
        $overview = [
            'total_topics' => Topic::where('status', 1)->count(),
            'total_replies' => Reply::where('status', 1)->count(),
            'today_topics' => Topic::whereDate('create_time', $today)->count(),
            'today_replies' => Reply::whereDate('create_time', $today)->count(),
            'total_users' => User::count(),
            'pending_topics' => Topic::where('status', 0)->count(),
            'pending_reports' => \App\Apps\CmsproForum\Models\Report::where('status', 0)->count(),
        ];

        // 最近30天趋势
        $startDate = now()->subDays(29)->toDateString();
        $trends = ForumStat::where('stat_date', '>=', $startDate)
            ->orderBy('stat_date', 'asc')
            ->get();

        // 帖子数最多的版块 TOP10
        $topCategories = \App\Apps\CmsproForum\Models\Category::orderBy('topic_count', 'desc')
            ->take(10)
            ->get(['id', 'name', 'topic_count', 'reply_count']);

        return view('cmspro.forum::Admin.stats.index', compact('overview', 'trends', 'topCategories'));
    }

    /**
     * 统计概览API（返回JSON）
     */
    public function overview()
    {
        $today = now()->toDateString();

        $overview = [
            'total_topics' => Topic::where('status', 1)->count(),
            'total_replies' => Reply::where('status', 1)->count(),
            'today_topics' => Topic::whereDate('create_time', $today)->count(),
            'today_replies' => Reply::whereDate('create_time', $today)->count(),
            'total_users' => User::count(),
            'pending_topics' => Topic::where('status', 0)->count(),
            'pending_reports' => \App\Apps\CmsproForum\Models\Report::where('status', 0)->count(),
        ];

        return response()->json(['code' => 0, 'msg' => '', 'data' => $overview]);
    }

    /**
     * 统计趋势API（返回JSON）
     */
    public function trend(Request $request)
    {
        $days = $request->input('days', 30);
        $startDate = now()->subDays($days - 1)->toDateString();

        $trends = ForumStat::where('stat_date', '>=', $startDate)
            ->orderBy('stat_date', 'asc')
            ->get();

        return response()->json(['code' => 0, 'msg' => '', 'data' => $trends]);
    }
}
