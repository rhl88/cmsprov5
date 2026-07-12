<?php

namespace App\Apps\CmsproAiproxy\Adapters;

use App\Apps\CmsproAiproxy\Contracts\UpstreamProtocolInterface;
use App\Apps\CmsproAiproxy\Models\Channel;

abstract class BaseAdapter implements UpstreamProtocolInterface
{
    protected Channel $channel;

    public function __construct(Channel $channel)
    {
        $this->channel = $channel;
    }

    /**
     * 非流式Chat补全
     */
    abstract public function chatCompletions(array $params): array;

    /**
     * 流式Chat补全，返回Generator逐块输出
     */
    abstract public function chatCompletionsStream(array $params): \Generator;

    /**
     * 测试连通性
     */
    abstract public function testConnection(): array;

    /**
     * 从上游获取可用模型列表
     * 子类可覆写以支持从上游 API 拉取，默认返回渠道存储的模型列表
     */
    public function discoverModels(): array
    {
        $models = [];
        foreach ($this->channel->models as $m) {
            $models[] = [
                'id' => $m['name'] ?? '',
                'name' => $m['name'] ?? '',
                'type' => $m['type'] ?? '',
            ];
        }
        return $models;
    }

    /**
     * 获取超时时间
     */
    protected function getTimeout(): int
    {
        return $this->channel->timeout ?: 60;
    }

    /**
     * 创建Guzzle HTTP客户端
     */
    protected function createClient(array $options = []): \GuzzleHttp\Client
    {
        $defaults = [
            'timeout' => $this->getTimeout(),
            'connect_timeout' => 10,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->channel->api_key,
                'Content-Type' => 'application/json',
            ],
            'verify' => $this->shouldVerifySsl(),
        ];

        return new \GuzzleHttp\Client(array_merge($defaults, $options));
    }

    /**
     * 是否启用 SSL 证书校验
     * 生产环境必须开启；本地开发若遇 cURL error 60 可临时关闭
     */
    protected function shouldVerifySsl(): bool
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_aiproxy_verify_ssl')->value('value');
            return (bool) (int) ($value ?? 1);
        } catch (\Throwable $e) {
            return true;
        }
    }
}
