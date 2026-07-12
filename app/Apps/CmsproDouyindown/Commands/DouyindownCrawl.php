<?php

namespace App\Apps\CmsproDouyindown\Commands;

use App\Apps\CmsproDouyindown\Models\Blogger;
use App\Apps\CmsproDouyindown\Services\DouyinCrawlService;
use Illuminate\Console\Command;

class DouyindownCrawl extends Command
{
    protected $signature = 'cmspro:douyindown-crawl {blogger_id : 博主ID}';
    protected $description = '抓取抖音博主信息和视频列表';

    public function handle(): int
    {
        $bloggerId = (int) $this->argument('blogger_id');
        $blogger = Blogger::find($bloggerId);

        if (!$blogger) {
            $this->error("博主不存在（ID: {$bloggerId}）");
            return self::FAILURE;
        }

        if ($blogger->status != 1) {
            $this->error("博主已禁用，请先启用");
            return self::FAILURE;
        }

        $this->info("开始抓取博主：{$blogger->nickname}（ID: {$bloggerId}）");

        try {
            $crawlService = app(DouyinCrawlService::class);
            $stats = $crawlService->crawlBlogger($blogger);

            $this->line("发现视频：{$stats['videos_found']} 个");
            $this->line("新增视频：{$stats['videos_new']} 个");
            $this->line("博主信息更新：" . ($stats['blogger_updated'] ? '是' : '否'));

            // 抓取后自动解析待处理视频
            $resolvedCount = $this->autoResolvePending($blogger->id, $stats['videos_new']);
            if ($resolvedCount > 0) {
                $this->line("自动解析直链：{$resolvedCount} 个");
            }

            $this->info("抓取完成");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("抓取失败：{$e->getMessage()}");
            return self::FAILURE;
        }
    }

    protected function autoResolvePending(int $bloggerId, int $videosNew): int
    {
        $autoResolveConfig = $this->getConfig('auto_resolve_on_crawl', '1');
        if ($autoResolveConfig !== '1' || $videosNew <= 0) {
            return 0;
        }

        $downloadService = app(\App\Apps\CmsproDouyindown\Services\DouyinDownloadService::class);
        $pendingVideos = \App\Apps\CmsproDouyindown\Models\Video::where('blogger_id', $bloggerId)
            ->where('resolve_status', \App\Apps\CmsproDouyindown\Models\Video::STATUS_PENDING)
            ->limit(3)
            ->get();

        foreach ($pendingVideos as $video) {
            try {
                $downloadService->refreshDirectUrl($video->id);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('自动解析直链失败', [
                    'video_id' => $video->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $pendingVideos->count();
    }

    protected function getConfig(string $name, $default = '')
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_douyindown_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
