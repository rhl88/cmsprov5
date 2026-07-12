<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * 代理模型
 */
class Proxy extends BaseModel
{
    protected $table = 'app_cmspro_aistock_proxies';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 代理类型
    public const TYPE_HTTP = 1;
    public const TYPE_HTTPS = 2;
    public const TYPE_SOCKS5 = 3;
    public const TYPE_SOCKS4 = 4;

    protected $fillable = [
        'name',
        'type',
        'host',
        'port',
        'username',
        'password',
        'status',
        'is_alive',
        'fail_count',
        'success_count',
        'total_count',
        'last_used_at',
        'last_checked_at',
        'avg_response_ms',
        'sort',
        'remark',
    ];

    protected $casts = [
        'type' => 'integer',
        'port' => 'integer',
        'status' => 'integer',
        'is_alive' => 'integer',
        'fail_count' => 'integer',
        'success_count' => 'integer',
        'total_count' => 'integer',
        'avg_response_ms' => 'integer',
        'sort' => 'integer',
        'last_used_at' => 'datetime:Y-m-d H:i:s',
        'last_checked_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 获取代理类型文本
     */
    public function getTypeTextAttribute(): string
    {
        $types = [
            self::TYPE_HTTP => 'HTTP',
            self::TYPE_HTTPS => 'HTTPS',
            self::TYPE_SOCKS5 => 'SOCKS5',
            self::TYPE_SOCKS4 => 'SOCKS4',
        ];
        return $types[$this->type] ?? '未知';
    }

    /**
     * 构建代理URL（用于 Http::withProxy）
     */
    public function getProxyUrl(): string
    {
        $scheme = strtolower($this->getTypeTextAttribute());
        $auth = '';
        if ($this->username) {
            $auth = $this->username . ':' . $this->password . '@';
        }
        return $scheme . '://' . $auth . $this->host . ':' . $this->port;
    }

    /**
     * 记录使用成功
     */
    public function recordSuccess(int $responseMs = 0): void
    {
        $this->fail_count = 0;
        $this->success_count += 1;
        $this->total_count += 1;
        $this->is_alive = 1;
        $this->last_used_at = now();
        if ($responseMs > 0) {
            // 简单移动平均
            $this->avg_response_ms = $this->avg_response_ms > 0
                ? intval(($this->avg_response_ms * 0.8) + ($responseMs * 0.2))
                : $responseMs;
        }
        $this->save();
    }

    /**
     * 记录使用失败
     */
    public function recordFailure(): void
    {
        $this->fail_count += 1;
        $this->total_count += 1;
        $this->last_used_at = now();
        // 连续失败3次标记为不可用
        if ($this->fail_count >= 3) {
            $this->is_alive = 0;
        }
        $this->save();
    }

    /**
     * 获取一个可用的代理（轮询策略）
     */
    public static function getAvailable(): ?self
    {
        return static::where('status', 1)
            ->where('is_alive', 1)
            ->orderBy('sort')
            ->orderBy('last_used_at', 'asc')
            ->first();
    }

    /**
     * 获取一个可用的代理（随机策略）
     */
    public static function getRandom(): ?self
    {
        return static::where('status', 1)
            ->where('is_alive', 1)
            ->inRandomOrder()
            ->first();
    }
}
