<?php

namespace App\Apps\CmsproVideoanalysis\Controllers\Admin;

use App\Apps\CmsproVideoanalysis\Models\VideoAnalysis;
use App\Apps\CmsproVideoanalysis\Models\VideoBlogger;
use App\Apps\CmsproVideoanalysis\Services\VideoAnalysisService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 视频管理控制器
 */
class VideoController extends Controller
{
    /**
     * 视频列表页面
     */
    public function index()
    {
        return view('cmspro.videoanalysis::Admin.videos.index');
    }

    /**
     * 视频详情页面
     */
    public function show($id)
    {
        $video = VideoAnalysis::with('blogger')->find($id);
        if (!$video) {
            abort(404, '视频不存在');
        }
        return view('cmspro.videoanalysis::Admin.videos.detail', compact('video'));
    }

    /**
     * 视频列表API
     */
    public function list(Request $request)
    {
        $query = VideoAnalysis::with('blogger');

        if ($bloggerId = $request->input('blogger_id')) {
            $query->where('blogger_id', $bloggerId);
        }
        if (strlen($request->input('analysis_status', '')) > 0) {
            $query->where('analysis_status', (int) $request->input('analysis_status'));
        }
        if ($keyword = $request->input('keyword')) {
            $query->where('title', 'like', "%{$keyword}%");
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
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

    /**
     * 视频详情API
     */
    public function detail($id)
    {
        $video = VideoAnalysis::with('blogger')->find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $video]);
    }

    /**
     * 手动触发分析
     */
    public function analyze($id)
    {
        $video = VideoAnalysis::find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }

        if ($video->analysis_status == VideoAnalysis::STATUS_ANALYZING) {
            return response()->json(['code' => 400, 'message' => '视频正在分析中，请稍候'], 400);
        }

        try {
            $analysisService = app(VideoAnalysisService::class);
            $result = $analysisService->analyzeVideo($video);

            return response()->json([
                'code' => 0,
                'message' => '分析完成',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '分析失败：' . $e->getMessage()], 500);
        }
    }
}
