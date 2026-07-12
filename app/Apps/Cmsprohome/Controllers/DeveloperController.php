<?php

namespace App\Apps\Cmsprohome\Controllers;

use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketDeveloper;
use Illuminate\Routing\Controller;

class DeveloperController extends Controller
{
    /**
     * 开发者主页
     *
     * @param string $username 开发者用户名（唯一标识）
     */
    public function show($username)
    {
        // 按用户名查找开发者，仅启用状态
        $developer = MarketDeveloper::where('username', $username)
            ->where('status', 1)
            ->firstOrFail();

        // 获取该开发者的已上架且审核通过的应用
        $apps = MarketApp::where('developer_id', $developer->id)
            ->where('status', 1)
            ->where('review_status', 'approved')
            ->with('category')
            ->orderBy('is_featured', 'desc')
            ->orderBy('create_time', 'desc')
            ->paginate(12);

        // 统计数据
        $avgRating = $apps->avg('rating');
        $stats = [
            'app_count' => $apps->total(),
            'total_downloads' => $apps->sum('downloads'),
            'avg_rating' => ($avgRating && $avgRating > 0) ? number_format($avgRating, 1) : '5.0',
        ];

        return view('cmsprohome::developer', compact('developer', 'apps', 'stats'));
    }
}
