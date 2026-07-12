<?php

namespace App\Apps\CmsproVideoanalysis\Services;

use App\Apps\CmsproAistock\Services\AiService;
use App\Apps\CmsproVideoanalysis\Models\VideoAnalysis;
use App\Apps\CmsproVideoanalysis\Models\VideoBlogger;
use Illuminate\Support\Facades\Log;

/**
 * 视频分析服务
 * 语音转文字（本地 Python ASR）+ AI多维度分析
 */
class VideoAnalysisService
{
    /**
     * 分析单个视频（完整流程）
     */
    public function analyzeVideo(VideoAnalysis $video): array
    {
        $video->update(['analysis_status' => VideoAnalysis::STATUS_ANALYZING]);

        $results = [
            'transcript' => null,
            'summary' => null,
            'concepts' => null,
            'sentiment' => null,
        ];

        try {
            // 步骤1：语音转文字（如有音频）
            if (!empty($video->video_url)) {
                try {
                    $transcript = $this->speechToTextFromVideo($video);
                    if ($transcript) {
                        $video->update(['transcript' => $transcript]);
                        $results['transcript'] = $transcript;
                    }
                } catch (\Throwable $e) {
                    Log::warning('语音转文字失败，降级为仅文本分析', [
                        'video_id' => $video->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // 步骤2：AI内容摘要
            try {
                $summary = $this->generateSummary($video);
                if ($summary) {
                    $video->update(['ai_summary' => $summary]);
                    $results['summary'] = $summary;
                }
            } catch (\Throwable $e) {
                Log::warning('AI内容摘要失败', ['video_id' => $video->id, 'error' => $e->getMessage()]);
            }

            // 步骤3：AI财经概念提取
            try {
                $concepts = $this->extractConcepts($video->transcript ?? '', $video->title ?? '');
                if ($concepts) {
                    $video->update(['ai_concepts' => json_encode($concepts, JSON_UNESCAPED_UNICODE)]);
                    $results['concepts'] = $concepts;
                }
            } catch (\Throwable $e) {
                Log::warning('AI财经概念提取失败', ['video_id' => $video->id, 'error' => $e->getMessage()]);
            }

            // 步骤4：AI情感分析
            try {
                $sentiment = $this->analyzeSentiment($video->transcript ?? '', $video->title ?? '');
                if ($sentiment) {
                    $video->update([
                        'ai_sentiment' => $sentiment['sentiment'] ?? 'neutral',
                        'ai_sentiment_detail' => $sentiment['detail'] ?? '',
                    ]);
                    $results['sentiment'] = $sentiment;
                }
            } catch (\Throwable $e) {
                Log::warning('AI情感分析失败', ['video_id' => $video->id, 'error' => $e->getMessage()]);
            }

            $video->update(['analysis_status' => VideoAnalysis::STATUS_COMPLETED]);

            return $results;
        } catch (\Throwable $e) {
            $video->update([
                'analysis_status' => VideoAnalysis::STATUS_FAILED,
                'analysis_error' => $e->getMessage(),
            ]);

            Log::error('视频分析失败', [
                'video_id' => $video->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * 从视频提取音频并转文字
     *
     * 链路：AudioExtractor 下载视频+ffmpeg提取音频 → AsrService 调用本地 Python /transcribe
     */
    protected function speechToTextFromVideo(VideoAnalysis $video): ?string
    {
        // 如果已有转写文本，直接返回
        if (!empty($video->transcript)) {
            return $video->transcript;
        }

        $audioExtractor = app(AudioExtractor::class);
        $audioFile = $audioExtractor->getAudioFile($video);

        if (!$audioFile) {
            Log::info('无法获取音频文件，跳过ASR', ['video_id' => $video->id]);
            return null;
        }

        try {
            $result = app(AsrService::class)->transcribe($audioFile);
            return $result['text'] ?? null;
        } finally {
            $audioExtractor->cleanup($audioFile);
        }
    }

    /**
     * AI内容摘要
     */
    public function generateSummary(VideoAnalysis $video): ?string
    {
        $aiService = app(AiService::class);

        $systemPrompt = '你是一个专业的财经视频内容分析专家，擅长从视频内容中提取核心信息并生成简洁的摘要。';

        $content = '';
        if (!empty($video->transcript)) {
            $content .= "视频语音转写内容：\n" . $video->transcript . "\n\n";
        }
        if (!empty($video->title)) {
            $content .= "视频标题：" . $video->title . "\n";
        }

        if (empty($content)) {
            return null;
        }

        $userPrompt = sprintf(
            "请根据以下视频内容，生成一段200字以内的内容摘要，重点提取与财经、股票、投资相关的信息：\n\n%s",
            $content
        );

        return $aiService->chat($systemPrompt, $userPrompt);
    }

    /**
     * AI博主画像
     */
    public function generateBloggerProfile(VideoBlogger $blogger, array $videos): ?string
    {
        $aiService = app(AiService::class);

        $systemPrompt = '你是一个专业的财经博主分析专家，擅长根据博主的内容风格和话题方向，生成博主画像分析。';

        $videoSummaries = collect($videos)->map(function ($video) {
            return sprintf(
                '标题：%s | 摘要：%s',
                $video['title'] ?? '',
                $video['ai_summary'] ?? ''
            );
        })->implode("\n");

        $userPrompt = sprintf(
            "请根据以下博主信息和近期视频内容，生成博主画像分析：\n\n博主昵称：%s\n粉丝数：%d\n简介：%s\n\n近期视频：\n%s\n\n请从以下维度分析：1.内容风格 2.主要话题方向 3.投资偏好 4.专业度评估",
            $blogger->nickname,
            $blogger->follower_count,
            $blogger->description,
            $videoSummaries
        );

        return $aiService->chat($systemPrompt, $userPrompt);
    }

    /**
     * AI财经概念提取
     */
    public function extractConcepts(string $transcript, string $title): ?array
    {
        if (empty($transcript) && empty($title)) {
            return null;
        }

        $aiService = app(AiService::class);

        $systemPrompt = '你是一个专业的财经概念提取专家，擅长从文本中提取财经相关概念和关键词。请返回JSON格式。';

        $userPrompt = sprintf(
            "请从以下内容中提取财经相关概念和关键词：\n\n标题：%s\n内容：%s\n\n请返回JSON格式：\n%s",
            $title,
            mb_substr($transcript, 0, 3000),
            json_encode([
                'concepts' => [
                    ['name' => '概念名称', 'category' => '行业/概念/政策/事件', 'relevance' => 0.9],
                ],
                'keywords' => ['关键词1', '关键词2'],
                'stock_mentions' => ['股票代码或名称'],
            ], JSON_UNESCAPED_UNICODE)
        );

        $result = $aiService->chat($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        // 解析JSON
        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            return null;
        }

        return json_decode($jsonStr, true);
    }

    /**
     * AI情感分析
     */
    public function analyzeSentiment(string $transcript, string $title): ?array
    {
        if (empty($transcript) && empty($title)) {
            return null;
        }

        $aiService = app(AiService::class);

        $systemPrompt = '你是一个专业的财经情感分析专家，擅长判断财经内容的市场情绪倾向。请返回JSON格式。';

        $userPrompt = sprintf(
            "请分析以下内容的财经情感倾向：\n\n标题：%s\n内容：%s\n\n请返回JSON格式：\n%s",
            $title,
            mb_substr($transcript, 0, 3000),
            json_encode([
                'sentiment' => 'bullish/bearish/neutral',
                'confidence' => 0.85,
                'detail' => '情感分析详情说明',
                'key_factors' => ['影响情感的关键因素1', '关键因素2'],
            ], JSON_UNESCAPED_UNICODE)
        );

        $result = $aiService->chat($systemPrompt, $userPrompt);
        if (!$result) {
            return null;
        }

        $jsonStr = $this->extractJson($result);
        if (!$jsonStr) {
            return null;
        }

        $data = json_decode($jsonStr, true);
        if (!$data) {
            return null;
        }

        return [
            'sentiment' => $data['sentiment'] ?? 'neutral',
            'detail' => $data['detail'] ?? '',
            'confidence' => $data['confidence'] ?? 0,
            'key_factors' => $data['key_factors'] ?? [],
        ];
    }

    /**
     * 从AI返回文本中提取JSON
     */
    protected function extractJson(string $text): ?string
    {
        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $text;
        }

        if (preg_match('/```json\s*(.+?)\s*```/s', $text, $matches)) {
            return $matches[1];
        }

        if (preg_match('/\{[^{}]*((?:[^{}]*|(?R))*)\}/s', $text, $matches)) {
            return $matches[0];
        }

        return null;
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
