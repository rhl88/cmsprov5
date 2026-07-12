<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Services\AnalysisService;
use App\Http\Controllers\Controller;

/**
 * 数据大屏控制器（后台）
 */
class DashboardController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.dashboard.index');
    }

    /**
     * 大屏概览数据
     */
    public function overview(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getDashboardOverview()]);
    }

    /**
     * 热点趋势
     */
    public function hotTopicTrend(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getHotTopicTrend(7)]);
    }

    /**
     * 概念分布
     */
    public function conceptDistribution(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getConceptDistribution()]);
    }

    /**
     * 异动统计
     */
    public function alertStats(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getAlertStats(7)]);
    }

    /**
     * 采集效率
     */
    public function crawlEfficiency(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getCrawlEfficiency(7)]);
    }

    /**
     * 实时异动
     */
    public function recentAlerts(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getRecentAlerts(10)]);
    }

    /**
     * 个股池TOP10
     */
    public function stockPoolTop10(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getStockPoolTop10()]);
    }
}
