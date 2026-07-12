<?php

namespace App\Apps\CmsproBangfan\Controllers\Home;

use App\Apps\CmsproBangfan\Models\Project;
use Illuminate\Routing\Controller;

class ProjectController extends Controller
{
    /**
     * 首页 - 展示所有项目
     */
    public function index()
    {
        $projects = Project::orderBy('sort', 'asc')
            ->orderBy('create_time', 'asc')
            ->get();

        $featured = $projects->where('featured', 1);
        $live = $projects->where('status', Project::STATUS_LIVE)->where('featured', 0);
        $allLive = $projects->where('status', Project::STATUS_LIVE);
        $soon = $projects->where('status', Project::STATUS_SOON)->where('featured', 0);

        // 统计数据
        $liveCount = $allLive->count();
        $platformSet = [];
        foreach ($projects as $p) {
            foreach ($p->getPlatformsArray() as $platform) {
                $platformSet[$platform] = true;
            }
        }
        $platformCount = count($platformSet);

        return view('bangfan::Home.index', compact('projects', 'featured', 'live', 'allLive', 'soon', 'liveCount', 'platformCount'));
    }

    /**
     * 关于邦藩
     */
    public function about()
    {
        return view('bangfan::Home.about');
    }
}
