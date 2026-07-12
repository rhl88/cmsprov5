<?php

namespace App\Apps\CmsproAistock\Controllers\User;

use App\Apps\CmsproAistock\Services\AnalysisService;
use App\Http\Controllers\Controller;

/**
 * 数据大屏控制器（用户端）
 */
class DashboardController extends Controller
{
    public function index()
    {
        return view('aistock::User.dashboard.index');
    }

    public function overview(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getDashboardOverview()]);
    }

    public function hotTopicTrend(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getHotTopicTrend(7)]);
    }

    public function conceptDistribution(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getConceptDistribution()]);
    }

    public function alertStats(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getAlertStats(7)]);
    }

    public function recentAlerts(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getRecentAlerts(10)]);
    }

    public function stockPoolTop10(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getStockPoolTop10()]);
    }

    public function crawlEfficiency(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getCrawlEfficiency()]);
    }
}
