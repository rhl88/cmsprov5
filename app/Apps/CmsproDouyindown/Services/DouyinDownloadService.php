<?php

namespace App\Apps\CmsproDouyindown\Services;

use App\Apps\CmsproDouyindown\Models\Video;
use Illuminate\Support\Facades\Log;

/**
 * 抖音下载对外输出服务
 *
 * 供其他应用调用，管理直链缓存与自动刷新，触发 Hook。
 */
class DouyinDownloadService
{
    /**
     * 获取单个视频直链（缓存未过期直接返回，否则自动触发解析）
     *
     * @param int $videoId 视频记录主键ID
     * @return string|null 直链URL或null
     */
    public function getDirectUrl(int $videoId): ?string
    {
        $video = Video::find($videoId);
        if (!$video) {
            return null;
        }

        return $this->getDirectUrlForVideo($video);
    }

    /**
     * 获取单个视频直链（内部方法，接收模型对象避免重复查询）
     *
     * @param Video $video 视频模型对象
     * @return string|null 直链URL或null
     */
    private function getDirectUrlForVideo(Video $video): ?string
    {
        // 缓存命中：直链未过期直接返回
        if (!$video->isDirectUrlExpired() && !empty($video->direct_url)) {
            return $video->direct_url;
        }

        // 缓存过期或不存在：触发重新解析
        return $this->refreshDirectUrl($video->id);
    }

    /**
     * 批量获取博主所有视频直链
     *
     * @param int $bloggerId 博主主键ID
     * @return array [{video_id, douyin_video_id, direct_url, expires_at}, ...]
     */
    public function getDirectUrlsByBlogger(int $bloggerId): array
    {
        $videos = Video::where('blogger_id', $bloggerId)
            ->orderBy('id', 'desc')
            ->get();

        $result = [];
        foreach ($videos as $video) {
            $directUrl = $this->getDirectUrlForVideo($video);
            $result[] = [
                'video_id' => $video->id,
                'douyin_video_id' => $video->video_id,
                'direct_url' => $directUrl,
                'expires_at' => $video->direct_url_expires_at,
            ];
        }

        return $result;
    }

    /**
     * 强制重新解析（忽略缓存）
     *
     * @param int $videoId 视频记录主键ID
     * @return string|null 直链URL或null
     */
    public function refreshDirectUrl(int $videoId): ?string
    {
        $video = Video::find($videoId);
        if (!$video) {
            return null;
        }

        try {
            $resolver = app(DouyinResolverService::class);
            $directUrl = $resolver->resolveDirectUrl($video);

            // 解析成功后触发 Hook
            if (!empty($directUrl)) {
                $this->triggerHook('douyindown.video.resolved', $video);
            }

            return $directUrl;
        } catch (\Throwable $e) {
            Log::error('刷新直链失败', [
                'video_id' => $videoId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 触发 Hook
     *
     * @param string $hookName Hook名称
     * @param mixed ...$args Hook参数
     */
    protected function triggerHook(string $hookName, ...$args): void
    {
        try {
            $hookManager = app(\App\Services\HookManager::class);
            $hookManager->doAction($hookName, ...$args);
        } catch (\Throwable $e) {
            Log::warning('触发Hook失败', [
                'hook' => $hookName,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
