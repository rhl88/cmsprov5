<?php

namespace App\Apps\CmsproVideoanalysis\Services;

use App\Apps\CmsproVideoanalysis\Models\AsrConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * ASR 服务对接层
 *
 * 通过 HTTP 调用本地部署的 Python Faster-Whisper 服务：
 *  - 业务转写 POST /transcribe
 *  - 可视化管理 GET/POST /admin/*
 */
class AsrService
{
    protected AsrConfig $config;

    public function __construct()
    {
        try {
            $this->config = AsrConfig::getSingleton();
        } catch (\Throwable $e) {
            // 配置表未创建时用默认值兜底，避免构造期抛异常
            $this->config = new AsrConfig([
                'api_url'    => 'http://127.0.0.1:8000',
                'model_name' => 'medium',
                'language'   => 'zh',
                'timeout'    => 300,
            ]);
        }
    }

    /**
     * 获取当前配置对象
     */
    public function getConfig(): AsrConfig
    {
        return $this->config;
    }

    /**
     * 业务转写：multipart 上传音频文件
     *
     * @param string $audioPath 本地音频文件绝对路径
     * @return array|null 成功返回 ['code'=>0, 'text'=>..., 'segments'=>..., 'lang'=>..., 'confidence'=>...]
     */
    public function transcribe(string $audioPath): ?array
    {
        if (!is_file($audioPath)) {
            Log::error('ASR转写失败：音频文件不存在', ['path' => $audioPath]);
            return null;
        }

        $url = $this->baseUrl() . '/transcribe';
        $timeout = (int) ($this->config->timeout ?: 300);

        try {
            $response = Http::timeout($timeout)
                ->attach('file', file_get_contents($audioPath), basename($audioPath))
                ->post($url, [
                    'lang' => $this->config->language ?: 'zh',
                ]);

            if (!$response->successful()) {
                Log::error('ASR转写请求失败', [
                    'url'    => $url,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return null;
            }

            $data = $response->json();
            if (!is_array($data) || ($data['code'] ?? -1) !== 0) {
                Log::error('ASR转写返回错误', ['url' => $url, 'data' => $data]);
                return null;
            }

            return $data;
        } catch (\Throwable $e) {
            Log::error('ASR转写异常', ['url' => $url, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 获取 Python 服务当前运行配置
     */
    public function getRunningConfig(): ?array
    {
        return $this->request('get', '/admin/config');
    }

    /**
     * 更新推理参数（vad_filter / beam_size），无需重载模型
     */
    public function updateParam(array $data): ?array
    {
        return $this->request('post', '/admin/update_param', $data);
    }

    /**
     * 切换转写模型（自动重载）
     */
    public function switchModel(string $model): ?array
    {
        return $this->request('post', '/admin/switch_model', ['model_name' => $model]);
    }

    /**
     * 获取服务实时运行状态（PID/内存/模型）
     */
    public function getStatus(): ?array
    {
        return $this->request('get', '/admin/status');
    }

    /**
     * 统一的 /admin/* 接口请求封装
     */
    protected function request(string $method, string $path, array $data = []): ?array
    {
        $url = $this->baseUrl() . $path;

        try {
            $response = Http::timeout(10)->{$method}($url, $data);

            if (!$response->successful()) {
                Log::error('ASR管理接口请求失败', [
                    'method' => strtoupper($method),
                    'url'    => $url,
                    'status' => $response->status(),
                ]);
                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::error('ASR管理接口异常', [
                'method' => strtoupper($method),
                'url'    => $url,
                'error'  => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 规范化服务基址（去除末尾斜杠）
     */
    protected function baseUrl(): string
    {
        return rtrim((string) $this->config->api_url, '/');
    }
}
