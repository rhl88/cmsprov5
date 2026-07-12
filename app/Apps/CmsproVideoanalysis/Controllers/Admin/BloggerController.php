<?php

namespace App\Apps\CmsproVideoanalysis\Controllers\Admin;

use App\Apps\CmsproVideoanalysis\Models\VideoBlogger;
use App\Apps\CmsproVideoanalysis\Services\DouyinCrawlService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 博主管理控制器
 */
class BloggerController extends Controller
{
    /**
     * 博主管理页面
     */
    public function index()
    {
        return view('cmspro.videoanalysis::Admin.bloggers.index');
    }

    /**
     * 博主列表API
     */
    public function list(Request $request)
    {
        $query = VideoBlogger::query();

        if ($platform = $request->input('platform')) {
            $query->where('platform', $platform);
        }
        if ($nickname = $request->input('nickname')) {
            $query->where('nickname', 'like', "%{$nickname}%");
        }
        if (strlen($request->input('status', '')) > 0) {
            $query->where('status', (int) $request->input('status'));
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
     * 添加博主
     */
    public function store(Request $request)
    {
        $request->validate([
            'blogger_url' => 'required|string|max:500',
            'platform' => 'nullable|string|max:20',
        ]);

        $bloggerUrl = $request->input('blogger_url');
        $platform = $request->input('platform', 'douyin');

        // 解析博主ID
        $crawlService = app(DouyinCrawlService::class);
        $bloggerId = $crawlService->parseBloggerId($bloggerUrl);

        if (!$bloggerId) {
            return response()->json(['code' => 400, 'message' => '无法从URL解析博主ID，请检查URL格式'], 400);
        }

        // 检查是否已存在
        $exists = VideoBlogger::where('blogger_id', $bloggerId)->exists();
        if ($exists) {
            return response()->json(['code' => 400, 'message' => '该博主已添加'], 400);
        }

        $blogger = VideoBlogger::create([
            'platform' => $platform,
            'blogger_url' => $bloggerUrl,
            'blogger_id' => $bloggerId,
            'status' => 1,
        ]);

        return response()->json(['code' => 0, 'message' => '添加成功', 'data' => $blogger]);
    }

    /**
     * 博主详情
     */
    public function show($id)
    {
        $blogger = VideoBlogger::with('videos')->find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $blogger]);
    }

    /**
     * 编辑博主
     */
    public function update(Request $request, $id)
    {
        $blogger = VideoBlogger::find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }

        $data = $request->only(['nickname', 'status', 'blogger_url']);
        // 只更新传入的字段
        $updateData = array_filter($data, function ($value) {
            return $value !== null && $value !== '';
        });

        $blogger->update($updateData);

        return response()->json(['code' => 0, 'message' => '更新成功', 'data' => $blogger]);
    }

    /**
     * 删除博主
     */
    public function destroy($id)
    {
        $blogger = VideoBlogger::find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }

        // 同时删除关联视频
        $blogger->videos()->delete();
        $blogger->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 手动触发采集
     */
    public function crawl($id)
    {
        $blogger = VideoBlogger::find($id);
        if (!$blogger) {
            return response()->json(['code' => 404, 'message' => '博主不存在'], 404);
        }

        if ($blogger->status != 1) {
            return response()->json(['code' => 400, 'message' => '博主已禁用，请先启用'], 400);
        }

        try {
            $crawlService = app(DouyinCrawlService::class);
            $stats = $crawlService->crawlBlogger($blogger);

            // 检查是否需要自动分析
            $autoAnalyze = $this->getConfigValue('auto_analyze', '1');
            if ($autoAnalyze === '1' && $stats['videos_new'] > 0) {
                $analysisService = app(\App\Apps\CmsproVideoanalysis\Services\VideoAnalysisService::class);
                $pendingVideos = VideoBlogger::find($id)->videos()
                    ->where('analysis_status', \App\Apps\CmsproVideoanalysis\Models\VideoAnalysis::STATUS_PENDING)
                    ->get();

                foreach ($pendingVideos as $video) {
                    try {
                        $analysisService->analyzeVideo($video);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('自动分析视频失败', [
                            'video_id' => $video->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }

            return response()->json([
                'code' => 0,
                'message' => sprintf('采集完成，发现%d个视频，新增%d个', $stats['videos_found'], $stats['videos_new']),
                'data' => $stats,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '采集失败：' . $e->getMessage()], 500);
        }
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, $default = '')
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_videoanalysis_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
