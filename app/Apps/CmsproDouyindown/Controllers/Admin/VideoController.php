<?php

namespace App\Apps\CmsproDouyindown\Controllers\Admin;

use App\Apps\CmsproDouyindown\Models\Video;
use App\Apps\CmsproDouyindown\Services\DouyinDownloadService;
use App\Apps\CmsproDouyindown\Services\DouyinResolverService;
use App\Apps\CmsproDouyindown\Services\DouyinVideoDownloadService;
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
        return view('cmspro.douyindown::Admin.videos.index');
    }

    /**
     * 视频列表API
     */
    public function list(Request $request)
    {
        $query = Video::with('blogger');

        if ($bloggerId = $request->input('blogger_id')) {
            $query->where('blogger_id', $bloggerId);
        }
        if (strlen($request->input('resolve_status', '')) > 0) {
            $query->where('resolve_status', (int) $request->input('resolve_status'));
        }
        if (strlen($request->input('download_status', '')) > 0) {
            $query->where('download_status', (int) $request->input('download_status'));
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

        // 附加博主昵称便于前端展示
        foreach ($list as $video) {
            $video->blogger_nickname = $video->blogger ? $video->blogger->nickname : '';
        }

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
        $video = Video::with('blogger')->find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $video]);
    }

    /**
     * 触发解析直链
     */
    public function resolve($id)
    {
        $video = Video::find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }

        if ($video->resolve_status == Video::STATUS_RESOLVING) {
            return response()->json(['code' => 400, 'message' => '视频正在解析中，请稍候'], 400);
        }

        try {
            $resolver = app(DouyinResolverService::class);
            $directUrl = $resolver->resolveDirectUrl($video);

            if (empty($directUrl)) {
                return response()->json(['code' => 500, 'message' => '未能解析到直链'], 500);
            }

            // 触发解析完成 Hook
            try {
                $hookManager = app(\App\Services\HookManager::class);
                $hookManager->doAction('douyindown.video.resolved', $video);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('触发解析完成Hook失败', [
                    'video_id' => $video->id,
                    'error' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'code' => 0,
                'message' => '解析成功',
                'data' => [
                    'direct_url' => $directUrl,
                    'expires_at' => $video->direct_url_expires_at,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '解析失败：' . $e->getMessage()], 500);
        }
    }

    /**
     * 获取直链（自动刷新过期缓存）
     */
    public function directUrl($id)
    {
        $video = Video::find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }

        try {
            $downloadService = app(DouyinDownloadService::class);
            $directUrl = $downloadService->getDirectUrl($video->id);

            if (empty($directUrl)) {
                return response()->json(['code' => 500, 'message' => '未能获取直链'], 500);
            }

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'direct_url' => $directUrl,
                    'expires_at' => $video->fresh()->direct_url_expires_at,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '获取失败：' . $e->getMessage()], 500);
        }
    }

    /**
     * 批量解析直链
     */
    public function batchResolve(Request $request)
    {
        $request->validate([
            'video_ids' => 'required|array|max:20',
            'video_ids.*' => 'integer',
        ]);

        $videoIds = $request->input('video_ids');
        $downloadService = app(DouyinDownloadService::class);
        $results = [];
        $successCount = 0;

        foreach ($videoIds as $vid) {
            try {
                $directUrl = $downloadService->refreshDirectUrl((int) $vid);
                $results[] = [
                    'video_id' => (int) $vid,
                    'success' => !empty($directUrl),
                    'direct_url' => $directUrl,
                ];
                if (!empty($directUrl)) {
                    $successCount++;
                }
            } catch (\Throwable $e) {
                $results[] = [
                    'video_id' => (int) $vid,
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'code' => 0,
            'message' => sprintf('批量解析完成，成功%d个，共%d个', $successCount, count($videoIds)),
            'data' => $results,
        ]);
    }

    /**
     * 删除单个视频
     */
    public function destroy($id)
    {
        $video = Video::find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }

        try {
            $video->delete();
            return response()->json(['code' => 0, 'message' => '删除成功']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '删除失败：' . $e->getMessage()], 500);
        }
    }

    /**
     * 下载单个视频到本地
     */
    public function download($id)
    {
        $video = Video::find($id);
        if (!$video) {
            return response()->json(['code' => 404, 'message' => '视频不存在'], 404);
        }

        if (empty($video->direct_url)) {
            return response()->json(['code' => 400, 'message' => '视频还未解析直链，请先解析'], 400);
        }

        try {
            $downloadService = app(DouyinVideoDownloadService::class);
            $result = $downloadService->downloadVideo($video);

            if ($result['success']) {
                return response()->json(['code' => 0, 'message' => '下载成功', 'data' => $result]);
            }

            return response()->json(['code' => 500, 'message' => $result['message']], 500);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '下载失败：' . $e->getMessage()], 500);
        }
    }

    /**
     * 批量删除视频
     */
    public function batchDelete(Request $request)
    {
        $request->validate([
            'video_ids' => 'required|array|max:100',
            'video_ids.*' => 'integer',
        ]);

        $videoIds = $request->input('video_ids');
        $deleted = 0;

        try {
            foreach ($videoIds as $vid) {
                $video = Video::find((int) $vid);
                if ($video) {
                    $video->delete();
                    $deleted++;
                }
            }

            return response()->json([
                'code' => 0,
                'message' => sprintf('批量删除完成，成功删除%d个，共%d个', $deleted, count($videoIds)),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 500, 'message' => '批量删除失败：' . $e->getMessage()], 500);
        }
    }
}
