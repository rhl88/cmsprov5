<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Services\AnalysisService;
use App\Http\Controllers\Controller;

/**
 * 数据量化分析控制器（后台）
 */
class AnalysisController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.analysis.index');
    }

    /**
     * 热点趋势
     */
    public function hotTopicTrend(AnalysisService $service)
    {
        $days = (int) request('days', 7);
        return response()->json(['code' => 0, 'data' => $service->getHotTopicTrend($days)]);
    }

    /**
     * 概念分布
     */
    public function conceptDistribution(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getConceptDistribution()]);
    }

    /**
     * 个股池分析
     */
    public function stockPoolAnalysis(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getStockPoolAnalysis()]);
    }

    /**
     * 异动统计
     */
    public function alertStats(AnalysisService $service)
    {
        $days = (int) request('days', 7);
        return response()->json(['code' => 0, 'data' => $service->getAlertStats($days)]);
    }

    /**
     * 采集效率
     */
    public function crawlEfficiency(AnalysisService $service)
    {
        $days = (int) request('days', 7);
        return response()->json(['code' => 0, 'data' => $service->getCrawlEfficiency($days)]);
    }

    /**
     * 关键词热度
     */
    public function keywordRanking(AnalysisService $service)
    {
        $days = (int) request('days', 7);
        return response()->json(['code' => 0, 'data' => $service->getKeywordRanking($days)]);
    }
}
