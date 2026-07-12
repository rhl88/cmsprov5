<?php

namespace App\Apps\CmsproSitestat\Controllers;

use App\Apps\CmsproSitestat\Services\SpiderService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SpiderController extends Controller
{
    public function __construct(
        protected SpiderService $spiderService
    ) {}

    /**
     * 蜘蛛统计页面
     */
    public function index()
    {
        return view('cmspro.sitestat::spider');
    }

    /**
     * 蜘蛛统计概览API
     */
    public function apiSpider(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-m-d', strtotime('-30 days')));
        $endDate = $request->input('end_date', date('Y-m-d'));

        $data = $this->spiderService->getSpiderOverview($startDate, $endDate);

        return response()->json(['code' => 0, 'data' => $data]);
    }

    /**
     * 蜘蛛访问明细API
     */
    public function apiSpiderVisits(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-m-d', strtotime('-7 days')));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('limit', 20);
        $spiderName = $request->input('spider_name');

        $data = $this->spiderService->getSpiderVisitList($startDate, $endDate, $page, $pageSize, $spiderName);

        return response()->json(['code' => 0, 'data' => $data]);
    }
}
