<?php

namespace App\Apps\CmsproIplocation\Services;

use App\Apps\CmsproIplocation\Czdb\DbSearcher;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

/**
 * IP归属地查询服务
 *
 * 封装纯真IP库（czdb）查询能力，支持IPv4/IPv6，可被其他应用通过依赖注入引用。
 *
 * 使用示例：
 *   $service = app(\App\Apps\CmsproIplocation\Services\IpLocationService::class);
 *   $result = $service->search('8.8.8.8');
 *   $result = $service->searchToArray('8.8.8.8');
 */
class IpLocationService
{
    /**
     * IPv4 数据库查询器实例
     */
    protected ?DbSearcher $ipv4Searcher = null;

    /**
     * IPv6 数据库查询器实例
     */
    protected ?DbSearcher $ipv6Searcher = null;

    /**
     * 查询IP归属地，返回原始字符串
     *
     * @param  string $ip IP地址（IPv4或IPv6）
     * @return string 归属地信息，如 "中国|0|北京|北京市|电信"
     */
    public function search(string $ip): string
    {
        try {
            $searcher = $this->getSearcher($ip);
            if ($searcher === null) {
                return '';
            }

            $result = $searcher->search($ip);
            return $result ?? '';
        } catch (\Throwable $e) {
            Log::error('IP归属地查询失败', [
                'ip' => $ip,
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    /**
     * 查询IP归属地，返回结构化数组
     *
     * @param  string $ip IP地址（IPv4或IPv6）
     * @return array{country: string, region: string, province: string, city: string, isp: string, ip: string, version: string}
     */
    public function searchToArray(string $ip): array
    {
        $result = $this->search($ip);

        // 付费版格式：使用 | 分隔（如 "中国|0|广东|清远|电信"）
        if (str_contains($result, '|')) {
            $parts = explode('|', $result);

            return [
                'ip'       => $ip,
                'country'  => $this->cleanField($parts[0] ?? ''),
                'region'   => $this->cleanField($parts[1] ?? ''),
                'province' => $this->cleanField($parts[2] ?? ''),
                'city'     => $this->cleanField($parts[3] ?? ''),
                'isp'      => $this->cleanField($parts[4] ?? ''),
                'version'  => $this->detectIpVersion($ip),
            ];
        }

        // 免费版格式：使用 \t 分隔ISP，地理部分用 – 或 - 分隔（如 "中国–广东–清远\t电信"）
        $isp = '';
        $geoPart = $result;
        if (str_contains($result, "\t")) {
            [$geoPart, $isp] = explode("\t", $result, 2);
        }

        $geoParts = preg_split('/[–—\-]/u', $geoPart);

        return [
            'ip'       => $ip,
            'country'  => $this->cleanField($geoParts[0] ?? ''),
            'region'   => '',
            'province' => $this->cleanField($geoParts[1] ?? ''),
            'city'     => $this->cleanField($geoParts[2] ?? ''),
            'isp'      => $this->cleanField($isp),
            'version'  => $this->detectIpVersion($ip),
        ];
    }

    /**
     * 查询IP归属地并记录日志
     *
     * @param  string      $ip        IP地址
     * @param  string|null $source    查询来源（如应用ID）
     * @param  int|null    $userId    操作用户ID
     * @return array{country: string, region: string, province: string, city: string, isp: string, ip: string, version: string}
     */
    public function searchWithLog(string $ip, ?string $source = null, ?int $userId = null): array
    {
        $result = $this->searchToArray($ip);

        if ($this->isLogEnabled()) {
            try {
                \App\Apps\CmsproIplocation\Models\IpLocationLog::create([
                    'ip'       => $ip,
                    'country'  => $result['country'],
                    'region'   => $result['region'],
                    'province' => $result['province'],
                    'city'     => $result['city'],
                    'isp'      => $result['isp'],
                    'version'  => $result['version'],
                    'source'   => $source,
                    'user_id'  => $userId,
                ]);
            } catch (\Throwable $e) {
                Log::error('IP查询日志写入失败', [
                    'ip' => $ip,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /**
     * 检查IP库是否已配置（密钥和文件是否就绪）
     */
    public function isConfigured(): bool
    {
        $key = $this->getConfigValue('db_key', '');
        $v4Path = $this->getDbPath('v4');

        return !empty($key) && !empty($v4Path) && file_exists($v4Path);
    }

    /**
     * 获取IPv4数据库文件路径
     */
    public function getIpv4DbPath(): string
    {
        return $this->getDbPath('v4');
    }

    /**
     * 获取IPv6数据库文件路径
     */
    public function getIpv6DbPath(): string
    {
        return $this->getDbPath('v6');
    }

    /**
     * 根据IP类型获取对应的查询器
     */
    protected function getSearcher(string $ip): ?DbSearcher
    {
        $version = $this->detectIpVersion($ip);

        if ($version === 'IPv4') {
            return $this->getIpv4Searcher();
        }

        if ($version === 'IPv6') {
            return $this->getIpv6Searcher();
        }

        return null;
    }

    /**
     * 获取IPv4查询器（惰性加载）
     */
    protected function getIpv4Searcher(): ?DbSearcher
    {
        if ($this->ipv4Searcher !== null) {
            return $this->ipv4Searcher;
        }

        $dbPath = $this->getDbPath('v4');
        if (empty($dbPath) || !file_exists($dbPath)) {
            return null;
        }

        $key = $this->getConfigValue('db_key', '');
        if (empty($key)) {
            return null;
        }

        $mode = $this->getConfigValue('search_mode', DbSearcher::QUERY_TYPE_BTREE);

        try {
            $this->ipv4Searcher = new DbSearcher($dbPath, $mode, $key);
            return $this->ipv4Searcher;
        } catch (\Throwable $e) {
            Log::error('IPv4数据库加载失败', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 获取IPv6查询器（惰性加载）
     */
    protected function getIpv6Searcher(): ?DbSearcher
    {
        if ($this->ipv6Searcher !== null) {
            return $this->ipv6Searcher;
        }

        $dbPath = $this->getDbPath('v6');
        if (empty($dbPath) || !file_exists($dbPath)) {
            return null;
        }

        $key = $this->getConfigValue('db_key', '');
        if (empty($key)) {
            return null;
        }

        $mode = $this->getConfigValue('search_mode', DbSearcher::QUERY_TYPE_BTREE);

        try {
            $this->ipv6Searcher = new DbSearcher($dbPath, $mode, $key);
            return $this->ipv6Searcher;
        } catch (\Throwable $e) {
            Log::error('IPv6数据库加载失败', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 判断IP版本
     */
    protected function detectIpVersion(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return 'IPv4';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return 'IPv6';
        }

        return 'unknown';
    }

    /**
     * 清理字段值（将占位符"0"替换为空字符串）
     */
    protected function cleanField(string $value): string
    {
        $value = trim($value);
        return ($value === '0' || $value === '') ? '' : $value;
    }

    /**
     * 获取数据库文件路径
     */
    protected function getDbPath(string $version): string
    {
        $fileName = $version === 'v4'
            ? 'cz88_public_v4.czdb'
            : 'cz88_public_v6.czdb';

        return storage_path('app/ipdb/' . $fileName);
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_iplocation_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * 查询日志是否启用
     */
    protected function isLogEnabled(): bool
    {
        return $this->getConfigValue('enable_log', '1') === '1';
    }

    /**
     * 析构时关闭数据库连接
     */
    public function __destruct()
    {
        if ($this->ipv4Searcher !== null) {
            try {
                $this->ipv4Searcher->close();
            } catch (\Throwable $e) {
                // 忽略关闭异常
            }
        }

        if ($this->ipv6Searcher !== null) {
            try {
                $this->ipv6Searcher->close();
            } catch (\Throwable $e) {
                // 忽略关闭异常
            }
        }
    }
}
