<?php

namespace App\Apps\CmsproAistock\Controllers\User;

use App\Apps\CmsproAistock\Services\AnalysisService;
use App\Http\Controllers\Controller;

/**
 * 数据量化分析控制器（用户端）
 */
class AnalysisController extends Controller
{
    public function index()
    {
        return view('aistock::User.analysis.index');
    }

    public function hotTopicTrend(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getHotTopicTrend(7)]);
    }

    public function conceptDistribution(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getConceptDistribution()]);
    }

    public function stockPoolAnalysis(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getStockPoolAnalysis()]);
    }

    public function alertStats(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getAlertStats(7)]);
    }

    public function keywordRanking(AnalysisService $service)
    {
        return response()->json(['code' => 0, 'data' => $service->getKeywordRanking(7)]);
    }
}
