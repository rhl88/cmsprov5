<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AppMarketService
{
    protected function getApiUrl(): string
    {
        return rtrim(config('apps.market.api_url'), '/');
    }

    protected function getApiKey(): string
    {
        return config('apps.market.api_key', '');
    }

    protected function getCmsproVersion(): string
    {
        // 优先使用数据库中的系统版本记录（升级后自动更新）
        $version = system_version();
        if ($version) {
            return $version;
        }
        // 兜底使用 APP_VERSION 环境变量
        return (string) config('app.version', '');
    }

    protected function getCacheTtl(): int
    {
        return config('apps.market.cache_ttl', 3600);
    }

    protected function getHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($this->getApiKey()) {
            $headers['Authorization'] = 'Bearer ' . $this->getApiKey();
        }

        return $headers;
    }

    protected function httpClient()
    {
        return Http::withHeaders($this->getHeaders())
            ->withOptions([
                // 虚拟主机普遍未配置 CA 信任库（openssl.cafile / curl.cainfo 为空），
                // 开启校验会直接报证书错误，故市场接口统一不做证书校验
                'verify' => false,
            ]);
    }

    /**
     * 去除域名 www. 前缀，用于兼容 www 子域名比较
     */
    protected function normalizeDomain(string $domain): string
    {
        return preg_replace('/^www\./i', '', $domain);
    }

    public function getApps(array $params = []): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            $cacheKey = 'market_apps_' . md5(json_encode($params));

            $data = Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($params) {
                $response = $this->httpClient()->get($this->getApiUrl() . '/api/market/apps', $params);

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                return $json['data'] ?? null;
            });

            if ($data === null) {
                // 官方接口不可用 → 降级读托管服务静态接口快照
                $static = $this->fetchStaticJson('static/market/apps.json');
                $data = is_array($static['data'] ?? null) ? $static['data'] : null;
            }

            if ($data === null) {
                return ApiResponse::error(50012, '应用市场服务不可用1');
            }

            // 对 items 按请求排序参数重排，忽略 is_featured 优先级（推荐不再混排在前面）
            if (!empty($data['items']) && is_array($data['items'])) {
                $sort = $params['sort'] ?? 'updated';
                $asc = ($params['order'] ?? 'desc') === 'asc';
                $data['items'] = self::sortMarketItems($data['items'], $sort, $asc);
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            Log::error('应用市场请求失败', ['error' => $e->getMessage()]);

            return ApiResponse::error(50012, '应用市场服务不可用2');
        }
    }

    /**
     * 市场应用列表排序：按 sort 字段重排，忽略服务端 is_featured 优先级。
     * 远程接口的列表结构不返回 updated_at/created_at（2026-12 实测），时间类排序若直接比较
     * 会恒等于 0、等于未排（推荐混排问题依旧）。故以首条探测字段是否存在：缺失时退化为
     * latest_version 版本号比较近似“最近更新”（版本号越大更新越近），保持不按推荐优先的口径。
     */
    public static function sortMarketItems(array $items, string $sort, bool $asc): array
    {
        $sortFieldMap = [
            'updated'   => 'updated_at',
            'created'   => 'created_at',
            'downloads' => 'downloads',
            'views'     => 'view_count',
            'rating'    => 'rating',
        ];
        $field = $sortFieldMap[$sort] ?? 'updated_at';
        // 远程列表结构统一，以首条探测字段是否存在
        $hasField = isset($items[0][$field]) && $items[0][$field] !== '' && $items[0][$field] !== null;

        usort($items, function ($a, $b) use ($field, $asc, $hasField) {
            if (!$hasField) {
                return $asc
                    ? version_compare((string) ($a['latest_version'] ?? ''), (string) ($b['latest_version'] ?? ''))
                    : version_compare((string) ($b['latest_version'] ?? ''), (string) ($a['latest_version'] ?? ''));
            }
            if (in_array($field, ['downloads', 'view_count'])) {
                $va = (int) ($a[$field] ?? 0);
                $vb = (int) ($b[$field] ?? 0);
                return $asc ? $va - $vb : $vb - $va;
            } elseif ($field === 'rating') {
                $va = (float) ($a[$field] ?? 0);
                $vb = (float) ($b[$field] ?? 0);
                return $asc ? $va <=> $vb : $vb <=> $va;
            } else {
                return $asc
                    ? ($a[$field] ?? '') <=> ($b[$field] ?? '')
                    : ($b[$field] ?? '') <=> ($a[$field] ?? '');
            }
        });

        return $items;
    }

    public function getAppDetail(string $appId): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            $cacheKey = "market_app_detail_{$appId}";

            $data = Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($appId) {
                $response = $this->httpClient()->get($this->getApiUrl() . "/api/market/apps/{$appId}");

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                return $json['data'] ?? null;
            });

            if ($data === null) {
                // 官方接口不可用 → 从静态快照中检索该应用
                $static = $this->fetchStaticJson('static/market/apps.json');
                foreach (($static['data']['items'] ?? []) as $item) {
                    if ((string) ($item['app_id'] ?? '') === $appId) {
                        $data = $item;
                        break;
                    }
                }
            }

            if ($data === null) {
                return ApiResponse::error(50006, '应用不存在');
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            Log::error('应用市场请求失败', ['error' => $e->getMessage()]);

            return ApiResponse::error(50012, '应用市场服务不可用3');
        }
    }

    public function downloadPackage(string $appId, string $version): string
    {
        $packagePath = config('apps.package_path');
        if (!\Illuminate\Support\Facades\File::isDirectory($packagePath)) {
            \Illuminate\Support\Facades\File::makeDirectory($packagePath, 0755, true);
        }

        $zipPath = "{$packagePath}/{$appId}-{$version}.zip";

        try {
            $apiUrl = $this->getApiUrl() . "/api/market/apps/{$appId}/download";
            Log::info('应用市场：请求下载应用包', [
                'app_id' => $appId,
                'version' => $version,
                'url' => $apiUrl,
            ]);

            $postData = [];
            if ($version && $version !== 'latest') {
                $postData['version'] = $version;
            }

            $response = $this->httpClient()->post($apiUrl, $postData);

            if (!$response->successful()) {
                // 托管服务 CDN 302 目标不可用：回退官方本地存储通道（fallback=1）
                Log::warning('应用市场：CDN 下载通道失败，回退本地存储', [
                    'app_id' => $appId,
                    'status' => $response->status(),
                ]);
                $response = $this->httpClient()->post($apiUrl . '?fallback=1', $postData);
            }

            if (!$response->successful()) {
                $status = $response->status();
                $body = $response->body();
                Log::error('应用市场：下载接口返回错误', [
                    'app_id' => $appId,
                    'status' => $status,
                    'body' => mb_substr($body, 0, 500),
                ]);

                $json = $response->json();
                $errMsg = $json['message'] ?? $json['msg'] ?? null;
                throw new \RuntimeException($errMsg ?: "市场接口返回HTTP {$status}");
            }

            $contentType = $response->header('Content-Type');

            if ($contentType && (str_contains($contentType, 'application/zip') || str_contains($contentType, 'application/octet-stream'))) {
                \Illuminate\Support\Facades\File::put($zipPath, $response->body());
                return $zipPath;
            }

            $json = $response->json();

            if (isset($json['code']) && $json['code'] !== 0) {
                $errMsg = $json['message'] ?? '未知错误';
                Log::error('应用市场：下载接口返回业务错误', [
                    'app_id' => $appId,
                    'code' => $json['code'],
                    'message' => $errMsg,
                ]);
                throw new \RuntimeException($errMsg);
            }

            $downloadUrl = $json['data']['download_url'] ?? $json['download_url'] ?? null;

            if ($downloadUrl) {
                $fileResponse = $this->httpClient()->get($downloadUrl);
                if (!$fileResponse->successful()) {
                    // CDN 直链失败：回退官方本地存储通道重新获取
                    $fallbackResponse = $this->httpClient()->post($apiUrl . '?fallback=1', $postData);
                    $fallbackType = $fallbackResponse->header('Content-Type');

                    if ($fallbackResponse->successful()
                        && $fallbackType
                        && (str_contains($fallbackType, 'application/zip') || str_contains($fallbackType, 'application/octet-stream'))) {
                        \Illuminate\Support\Facades\File::put($zipPath, $fallbackResponse->body());
                        return $zipPath;
                    }

                    throw new \RuntimeException('下载链接请求失败：HTTP ' . $fileResponse->status());
                }
                \Illuminate\Support\Facades\File::put($zipPath, $fileResponse->body());
                return $zipPath;
            }

            Log::error('应用市场：响应中无下载链接', [
                'app_id' => $appId,
                'content_type' => $contentType,
                'response_keys' => array_keys($json ?? []),
                'data_keys' => array_keys($json['data'] ?? []),
            ]);
            throw new \RuntimeException('市场接口未返回应用包下载地址');
        } catch (\Throwable $e) {
            Log::error('应用包下载失败', ['app_id' => $appId, 'error' => $e->getMessage()]);

            throw new \RuntimeException('应用下载失败：' . $e->getMessage());
        }
    }

    /**
     * 流式下载应用包并逐块上报进度（2.1.164 安装进度可视化）
     *
     * 与 downloadPackage 同目标（下载 zip 到本地缓存目录并返回路径），区别在于：
     * 以 stream 模式请求市场下载接口，逐块写入本地文件并通过 $onProgress 回调
     * 上报真实字节进度，供控制器以流式响应把进度推送给前端进度条。
     * 原 downloadPackage 保持不变，既有调用方零影响。
     *
     * @param  string   $appId      应用 ID
     * @param  string   $version    版本（latest 或具体版本号）
     * @param  callable $onProgress function (int $downloaded, int $total): void（total 可能为 0 表示未知）
     * @return string 下载后的 zip 本地路径
     */
    public function downloadPackageStream(string $appId, string $version, ?callable $onProgress = null): string
    {
        $packagePath = config('apps.package_path');
        if (!\Illuminate\Support\Facades\File::isDirectory($packagePath)) {
            \Illuminate\Support\Facades\File::makeDirectory($packagePath, 0755, true);
        }

        $zipPath = "{$packagePath}/{$appId}-{$version}.zip";

        try {
            $apiUrl = $this->getApiUrl() . "/api/market/apps/{$appId}/download";

            $postData = [];
            if ($version && $version !== 'latest') {
                $postData['version'] = $version;
            }

            $response = $this->httpClient()
                ->withOptions(['stream' => true, 'timeout' => 0, 'connect_timeout' => 15])
                ->post($apiUrl, $postData);

            if (!$response->successful()) {
                // 托管服务 CDN 302 目标不可用：回退官方本地存储通道（fallback=1）
                Log::warning('应用市场：CDN 流式下载通道失败，回退本地存储', [
                    'app_id' => $appId,
                    'status' => $response->status(),
                ]);
                $response = $this->httpClient()
                    ->withOptions(['stream' => true, 'timeout' => 0, 'connect_timeout' => 15])
                    ->post($apiUrl . '?fallback=1', $postData);
            }

            if (!$response->successful()) {
                // 错误响应体较小，整体读取后按业务错误解析（与 downloadPackage 语义一致）
                $json = json_decode($response->body(), true);
                $errMsg = $json['message'] ?? $json['msg'] ?? null;
                throw new \RuntimeException($errMsg ?: "市场接口返回HTTP {$response->status()}");
            }

            $contentType = $response->header('Content-Type');

            if ($contentType && (str_contains($contentType, 'application/zip') || str_contains($contentType, 'application/octet-stream'))) {
                $this->writeStreamToFile($response, $zipPath, $onProgress);
                return $zipPath;
            }

            $json = $response->json();

            if (isset($json['code']) && $json['code'] !== 0) {
                throw new \RuntimeException($json['message'] ?? '未知错误');
            }

            $downloadUrl = $json['data']['download_url'] ?? $json['download_url'] ?? null;

            if (!$downloadUrl) {
                throw new \RuntimeException('市场接口未返回应用包下载地址');
            }

            $fileResponse = $this->httpClient()
                ->withOptions(['stream' => true, 'timeout' => 0, 'connect_timeout' => 15])
                ->get($downloadUrl);

            if (!$fileResponse->successful()) {
                // CDN 直链失败：回退官方本地存储通道重新获取
                $fallbackResponse = $this->httpClient()
                    ->withOptions(['stream' => true, 'timeout' => 0, 'connect_timeout' => 15])
                    ->post($apiUrl . '?fallback=1', $postData);
                $fallbackType = $fallbackResponse->header('Content-Type');

                if ($fallbackResponse->successful()
                    && $fallbackType
                    && (str_contains($fallbackType, 'application/zip') || str_contains($fallbackType, 'application/octet-stream'))) {
                    $this->writeStreamToFile($fallbackResponse, $zipPath, $onProgress);
                    return $zipPath;
                }

                throw new \RuntimeException('下载链接请求失败：HTTP ' . $fileResponse->status());
            }

            $this->writeStreamToFile($fileResponse, $zipPath, $onProgress);
            return $zipPath;
        } catch (\Throwable $e) {
            Log::error('应用包流式下载失败', ['app_id' => $appId, 'error' => $e->getMessage()]);

            throw new \RuntimeException('应用下载失败：' . $e->getMessage());
        }
    }

    /**
     * 将流式响应体逐块写入文件并回调进度（64KB/块）
     */
    protected function writeStreamToFile($response, string $zipPath, ?callable $onProgress): void
    {
        $psrStream = $response->toPsrResponse()->getBody();

        // 流式响应 getSize() 可能为 null：优先 Content-Length 头
        $total = (int) ($psrStream->getSize() ?: $response->header('Content-Length'));

        $handle = fopen($zipPath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('无法写入应用包缓存文件');
        }

        $downloaded = 0;
        try {
            while (!$psrStream->eof()) {
                $chunk = $psrStream->read(64 * 1024);
                if ($chunk === '') {
                    break;
                }
                fwrite($handle, $chunk);
                $downloaded += strlen($chunk);
                if ($onProgress) {
                    ($onProgress)($downloaded, $total);
                }
            }
        } finally {
            fclose($handle);
            $psrStream->close();
        }
    }

    // ==================== Range 分步下载（断点续传） ====================
    //
    // 整体下载（downloadPackage / downloadPackageStream）是单次长请求，超时中断后
    // 从头重下且残缺包可能被当作有效缓存。分步下载由前端循环驱动：prepare 探测
    // 断点 → download-chunk 单片 Range 追加写盘 → finish 校验落位，单片数秒完成，
    // 任意环节超时只损失当前分片；落位前一律使用 .tmp 文件名，残缺数据永不占用
    // 正式缓存名（同时消除 10 分钟 TTL 误复用残缺包的问题）。
    //
    // 前置条件：市场端 download 端点需注册 GET 路由（Symfony BinaryFileResponse
    // 仅对 GET 请求处理 Range 头返回 206）。旧版市场端对 GET 返回错误时 prepare
    // 返回 range=false，前端回退整体下载通道，行为与改造前一致。

    /**
     * 分步下载的应用包缓存路径（与 downloadPackage 命名约定一致）。
     */
    public function packageZipPath(string $appId, string $version): string
    {
        $packagePath = config('apps.package_path');
        if (!\Illuminate\Support\Facades\File::isDirectory($packagePath)) {
            \Illuminate\Support\Facades\File::makeDirectory($packagePath, 0755, true);
        }

        return "{$packagePath}/{$appId}-{$version}.zip";
    }

    /**
     * 按 PHP 环境智能决定分片大小：默认 2MB（单片数秒完成，稳压网关超时），
     * max_execution_time 受限或 set_time_limit 被禁用时降为 1MB。
     */
    public function calcChunkSize(): int
    {
        $size = 2 * 1048576;
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        $setTimeLimitUsable = function_exists('set_time_limit') && !in_array('set_time_limit', $disabled, true);
        $maxExec = (int) ini_get('max_execution_time');
        if (!$setTimeLimitUsable || ($maxExec > 0 && $maxExec <= 60)) {
            $size = 1048576;
        }

        return $size;
    }

    /**
     * 校验本地已有包是否为有效 ZIP（存在 + 一致性检查 + 可选大小匹配）。
     */
    public function hasValidCachedPackage(string $path, ?int $expectedTotal = null): bool
    {
        if (!is_file($path)) {
            return false;
        }
        if ($expectedTotal !== null && (int) filesize($path) !== $expectedTotal) {
            return false;
        }
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CHECKCONS) !== true) {
            return false;
        }
        $zip->close();

        return true;
    }

    /**
     * 分步下载初始化：探测远端包元信息与本地断点。
     *
     * @return array{success: bool, ready?: bool, range?: bool, total?: int,
     *               downloaded?: int, chunk_size?: int, message?: string}
     *         ready=true 表示本地已有有效完整包可直接复用；range=false 表示市场端
     *         不支持断点续传，调用方应回退整体下载通道
     */
    public function preparePackageDownload(string $appId, string $version): array
    {
        $zipPath = $this->packageZipPath($appId, $version);
        if ($this->hasValidCachedPackage($zipPath)) {
            return ['success' => true, 'ready' => true, 'message' => '应用包已缓存，直接复用'];
        }

        $meta = $this->probeRemotePackage($appId, $version);
        if (!$meta['success']) {
            Log::error('应用包分步下载初始化失败', ['app_id' => $appId, 'version' => $version, 'error' => $meta['message'] ?? '']);

            return $meta;
        }

        $resume = $this->resolveResumeState($appId, $version, $zipPath . '.tmp', $meta);
        if ($resume['cleared']) {
            Log::info('应用包断点缓存已清除（指纹变化或无有效记录）', ['app_id' => $appId, 'version' => $version]);
        }

        return [
            'success' => true,
            'ready' => false,
            'range' => $meta['range'],
            'total' => $meta['total'],
            'downloaded' => $resume['downloaded'],
            'chunk_size' => $this->calcChunkSize(),
        ];
    }

    /**
     * 探测远端包元信息：GET + Range: bytes=0-0（HEAD 在部分网关会被误判，GET 才是真实结论）。
     *
     * @return array{success: bool, range?: bool, total?: int, fingerprint?: string, message?: string}
     */
    protected function probeRemotePackage(string $appId, string $version): array
    {
        $params = $this->marketDownloadParams($version);
        $url = $this->marketDownloadUrl($appId);

        $lastMessage = '';

        // 先走优先 CDN 通道，失败或非 206/200 时回退官方本地存储通道一次
        foreach ([$url, $url . '?fallback=1'] as $index => $requestUrl) {
            try {
                $response = $this->httpClient()
                    ->withHeaders(['Range' => 'bytes=0-0'])
                    ->timeout(30)
                    ->get($requestUrl, $params);
            } catch (\Throwable $e) {
                $lastMessage = '连接市场服务器失败：' . $e->getMessage();
                if ($index === 1) {
                    return ['success' => false, 'message' => $lastMessage];
                }
                continue;
            }

            $status = $response->status();
            if ($status !== 206 && $status !== 200) {
                $lastMessage = "市场端不支持 GET 分步下载（HTTP {$status}）";
                if ($index === 1) {
                    // 旧版市场端无 GET 路由（POST-only）：标记不支持断点续传，
                    // 前端据此回退 download-stream 原通道，行为与改造前完全一致
                    return ['success' => true, 'range' => false, 'total' => 0, 'fingerprint' => '',
                        'message' => $lastMessage . '，将回退整体下载通道'];
                }
                continue;
            }

            $psr = $response->toPsrResponse();
            $rangeSupported = $status === 206;
            $total = 0;

            if ($rangeSupported) {
                // Content-Range: bytes 0-0/5914592 → 取斜杠后的总大小
                if (preg_match('#/\s*(\d+)\s*$#', $psr->getHeaderLine('Content-Range'), $m)) {
                    $total = (int) $m[1];
                }
            } else {
                $total = (int) $psr->getHeaderLine('Content-Length');
            }

            // CDN 忽略 Range 返回全量 200 时，仍尝试回退本地通道确认是否支持 206
            if ($index === 0 && ! $rangeSupported) {
                $lastMessage = 'CDN 未按 Range 返回分片';
                continue;
            }

            if ($total <= 0) {
                return ['success' => false, 'message' => '无法获取应用包大小'];
            }

            return [
                'success' => true,
                'range' => $rangeSupported,
                'total' => $total,
                'fingerprint' => $psr->getHeaderLine('ETag') . '|' . $psr->getHeaderLine('Last-Modified'),
            ];
        }

        return ['success' => false, 'message' => $lastMessage ?: '无法连接市场服务器'];
    }

    /**
     * 下载单个 Range 分片并追加写入 .tmp 文件。
     *
     * .tmp 内容恒为「已收到的有效 206 数据」的连续前缀：非 206 响应体（错误
     * JSON 等）一律不落盘；网络中断时 sink 中已收到的部分字节仍有效，合并后
     * 以实际位置作为新断点返回。允许 offset 落后于本地实际大小（上次中断残留），
     * 此时自动从实际位置继续。
     *
     * @return array{success: bool, downloaded?: int, total?: int, resync?: bool, http_code?: int, message?: string}
     */
    public function downloadPackageChunk(string $appId, string $version, int $offset, int $length, int $total): array
    {
        $zipPath = $this->packageZipPath($appId, $version);
        $tmpPath = $zipPath . '.tmp';

        clearstatcache(true, $tmpPath);
        $localSize = is_file($tmpPath) ? (int) filesize($tmpPath) : 0;
        if ($localSize < $offset) {
            return ['success' => false, 'resync' => true, 'downloaded' => $localSize,
                'message' => '本地断点落后于请求位置，已请求从头重下'];
        }
        if ($localSize > $offset) {
            $offset = $localSize;
        }

        // 分片文件名带最终 offset 唯一化（必须在断点超前修正之后构造）：Windows 下
        // sink 句柄延迟释放会锁住同名文件，复用固定名偶发 Permission denied，唯一名彻底规避
        $chunkPath = $tmpPath . '.' . $offset . '.chunk';
        @unlink($chunkPath);

        $expected = min($length, $total - $offset);
        $statusCode = 0;
        $interrupted = false;
        $errorMessage = '';
        try {
            $response = $this->httpClient()
                ->withHeaders(['Range' => 'bytes=' . $offset . '-' . ($offset + $length - 1)])
                ->timeout(60)
                ->withOptions(['sink' => $chunkPath])
                ->get($this->marketDownloadUrl($appId), $this->marketDownloadParams($version));
            $statusCode = $response->status();
        } catch (\Throwable $e) {
            $interrupted = true;
            $errorMessage = $e->getMessage();
        }

        // 非 206（CDN 302 目标不支持 Range 或本地通道拒绝）：回退官方本地存储通道重试一次
        if (! $interrupted && $statusCode !== 206) {
            @unlink($chunkPath);
            try {
                $response = $this->httpClient()
                    ->withHeaders(['Range' => 'bytes=' . $offset . '-' . ($offset + $length - 1)])
                    ->timeout(60)
                    ->withOptions(['sink' => $chunkPath])
                    ->get($this->marketDownloadUrl($appId) . '?fallback=1', $this->marketDownloadParams($version));
                $statusCode = $response->status();
            } catch (\Throwable $e) {
                $interrupted = true;
                $errorMessage = $e->getMessage();
            }
        }

        // 非 206 响应（限流 429、服务端错误等）：chunk 内容不可信，丢弃并保持断点不动
        $chunkSize = is_file($chunkPath) ? (int) filesize($chunkPath) : 0;
        if (!$interrupted && $statusCode !== 206) {
            @unlink($chunkPath);
            if ($statusCode === 200) {
                return ['success' => false, 'downloaded' => $offset,
                    'message' => '市场端未按 Range 返回分片，请确认市场端已升级到支持断点续传的版本'];
            }

            return ['success' => false, 'downloaded' => $offset, 'http_code' => $statusCode,
                'message' => "分片下载返回 HTTP {$statusCode}" . ($statusCode === 429 ? '（触发限流，将自动退避重试）' : '')];
        }

        // 合并有效分片（网络中断时 chunk 中已收到的部分数据同样有效，保留为新断点）
        if ($chunkSize > 0) {
            $this->appendFile($chunkPath, $tmpPath);
        }
        @unlink($chunkPath);

        $downloaded = $offset + $chunkSize;
        if ($interrupted) {
            return ['success' => false, 'downloaded' => $downloaded,
                'message' => '网络中断：' . $errorMessage . '（已保留 ' . $chunkSize . ' 字节，重试将从断点继续）'];
        }
        if ($chunkSize !== $expected) {
            return ['success' => false, 'downloaded' => $downloaded,
                'message' => "分片数据不完整（收到 {$chunkSize} / 预期 {$expected} 字节）"];
        }

        return ['success' => true, 'downloaded' => $downloaded, 'total' => $total];
    }

    /**
     * 分步下载收尾：大小校验 + ZIP 一致性检查后把 .tmp 落位为正式缓存包。
     *
     * 失败不删除 .tmp（保留断点供修复后继续），仅在 ZIP 结构性损坏（续传已无意义）
     * 时清除缓存请求从头重下。总大小从断点指纹记录读取，避免信任客户端参数。
     */
    public function finishPackageDownload(string $appId, string $version): array
    {
        $zipPath = $this->packageZipPath($appId, $version);
        $tmpPath = $zipPath . '.tmp';
        $metaPath = $this->chunkMetaPath($appId, $version);

        $total = 0;
        if (is_file($metaPath)) {
            $meta = json_decode((string) file_get_contents($metaPath), true);
            $total = (int) ($meta['total'] ?? 0);
        }

        clearstatcache(true, $tmpPath);
        $size = is_file($tmpPath) ? (int) filesize($tmpPath) : 0;
        if ($total > 0 && $size !== $total) {
            return ['success' => false, 'downloaded' => $size,
                'message' => "应用包大小校验失败（本地 {$size} / 远端 {$total} 字节），将继续断点下载"];
        }

        $zip = new \ZipArchive();
        if (!is_file($tmpPath) || $zip->open($tmpPath, \ZipArchive::CHECKCONS) !== true) {
            @unlink($tmpPath);
            @unlink($metaPath);

            return ['success' => false, 'downloaded' => 0, 'resync' => true,
                'message' => '应用包不完整或已损坏（已清除缓存，请重新下载）'];
        }
        $zip->close();

        if (!@rename($tmpPath, $zipPath)) {
            return ['success' => false, 'downloaded' => $size, 'message' => '应用包落位失败，请检查目录写入权限'];
        }
        @unlink($metaPath);

        return ['success' => true, 'finished' => true, 'size' => $size,
            'zip_path' => basename($zipPath), 'message' => '下载完成'];
    }

    /**
     * 分步下载断点指纹文件路径（记录远端 total / ETag / Last-Modified）。
     */
    protected function chunkMetaPath(string $appId, string $version): string
    {
        return config('apps.package_path') . "/{$appId}-{$version}.download_meta.json";
    }

    /**
     * 解析分步下载的续传状态：无有效指纹记录（首次下载或历史残留）、指纹不匹配
     * （远端包已更新）、本地超过远端总大小 → 清零重下；其余从本地实际大小续传。
     *
     * @return array{downloaded: int, cleared: bool}
     */
    protected function resolveResumeState(string $appId, string $version, string $tmpPath, array $meta): array
    {
        $metaPath = $this->chunkMetaPath($appId, $version);
        clearstatcache(true, $tmpPath);
        $localSize = is_file($tmpPath) ? (int) filesize($tmpPath) : 0;
        $oldMeta = is_file($metaPath) ? json_decode((string) file_get_contents($metaPath), true) : null;

        $fingerprint = (string) ($meta['fingerprint'] ?? '');
        $total = (int) ($meta['total'] ?? 0);
        $trusted = is_array($oldMeta)
            && ($oldMeta['fingerprint'] ?? '') === $fingerprint
            && (int) ($oldMeta['total'] ?? 0) === $total;

        $cleared = false;
        if ($localSize > 0 && (!$trusted || $localSize > $total)) {
            @unlink($tmpPath);
            $localSize = 0;
            $cleared = true;
        }

        $dir = dirname($metaPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($metaPath, json_encode(['fingerprint' => $fingerprint, 'total' => $total]), LOCK_EX);

        return ['downloaded' => min($localSize, $total), 'cleared' => $cleared];
    }

    /**
     * 追加文件内容（分片合并），64KB/块流式拷贝。
     */
    protected function appendFile(string $source, string $target): void
    {
        $in = fopen($source, 'rb');
        if ($in === false) {
            throw new \RuntimeException('无法读取分片临时文件');
        }
        try {
            $out = fopen($target, 'ab');
            if ($out === false) {
                throw new \RuntimeException('无法写入应用包临时文件');
            }
            try {
                while (!feof($in)) {
                    fwrite($out, (string) fread($in, 64 * 1024));
                }
            } finally {
                fclose($out);
            }
        } finally {
            fclose($in);
        }
    }

    protected function marketDownloadUrl(string $appId): string
    {
        return $this->getApiUrl() . "/api/market/apps/{$appId}/download";
    }

    /**
     * 市场下载接口请求参数（latest 时不带 version，与 downloadPackage 口径一致）。
     */
    protected function marketDownloadParams(string $version): array
    {
        return ($version && $version !== 'latest') ? ['version' => $version] : [];
    }

    public function checkAppUpdate(string $appId, string $currentVersion): ?array
    {
        if (!config('apps.market.enabled')) {
            return null;
        }

        try {
            $cacheKey = "market_app_update_{$appId}_{$currentVersion}";

            return Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($appId, $currentVersion) {
                $response = $this->httpClient()->get($this->getApiUrl() . "/api/market/apps/{$appId}/versions");

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                $data = $json['data'] ?? [];

                if (empty($data)) {
                    return null;
                }

                // 过滤出比当前版本高的所有版本
                $availableVersions = collect($data)
                    ->filter(fn ($v) => version_compare($v['version'], $currentVersion, '>'))
                    ->values()
                    ->all();

                if (empty($availableVersions)) {
                    return null;
                }

                // 按 semver 升序排列（version_compare 返回 -1/0/1，需用 usort）
                usort($availableVersions, fn ($a, $b) => version_compare($a['version'], $b['version']));

                $latest = $availableVersions[count($availableVersions) - 1];
                $next = $availableVersions[0];

                return [
                    // 向后兼容字段（对应最新版本）
                    'version' => $latest['version'],
                    'changelog' => $latest['changelog'] ?? null,
                    // 新增字段：完整版本信息
                    'current_version' => $currentVersion,
                    'latest_version' => $latest['version'],
                    'next_version' => $next['version'],
                    'available_versions' => array_map(fn ($v) => [
                        'version' => $v['version'],
                        'changelog' => $v['changelog'] ?? null,
                    ], $availableVersions),
                ];
            });
        } catch (\Throwable) {
            return null;
        }
    }

    public function getCategories(): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            $cacheKey = 'market_categories';

            $data = Cache::remember($cacheKey, $this->getCacheTtl(), function () {
                $response = $this->httpClient()->get($this->getApiUrl() . '/api/market/categories');

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                return $json['data'] ?? null;
            });

            if ($data === null) {
                return ApiResponse::error(50012, '应用市场服务不可用4');
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            return ApiResponse::error(50012, '应用市场服务不可用5');
        }
    }

    /**
     * 市场首页聚合数据（随机推荐/官方精选/推荐位区块）
     *
     * 短缓存（60秒）：random 为随机推荐，长缓存会导致多次刷新结果相同
     */
    public function getHome(bool $refresh = false): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            // refresh=1：跳过缓存重新拉取（供站点端「不可错过的应用」换一批使用）
            $data = $refresh
                ? $this->fetchHome()
                : Cache::remember('market_home', 60, function () {
                    return $this->fetchHome();
                });

            if ($data === null) {
                // 官方接口不可用 → 降级读静态首页快照
                $static = $this->fetchStaticJson('static/market/home.json');
                $data = is_array($static['data'] ?? null) ? $static['data'] : null;
            }

            if ($data === null) {
                return ApiResponse::error(50012, '应用市场服务不可用6');
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            Log::error('应用市场首页请求失败', ['error' => $e->getMessage()]);

            return ApiResponse::error(50012, '应用市场服务不可用7');
        }
    }

    /**
     * 请求市场服务端首页聚合数据（返回 null 表示服务不可用）
     */
    private function fetchHome(): ?array
    {
        $response = $this->httpClient()->get($this->getApiUrl() . '/api/market/home');

        if (!$response->successful()) {
            return null;
        }

        $json = $response->json();
        return $json['data'] ?? null;
    }

    /**
     * 托管服务静态接口基地址
     *
     * 优先读取官方下发的静态接口地址（GET /api/hosting/meta），成功后缓存；
     * 官方接口故障时沿用缓存值，静态接口仍可直连，实现「官方故障不中断」。
     */
    protected function getStaticBaseUrl(): string
    {
        $cached = Cache::get('market_static_base_url');
        if (is_string($cached) && $cached !== '') {
            return rtrim($cached, '/');
        }

        try {
            $response = $this->httpClient()->timeout(10)->get($this->getApiUrl() . '/api/hosting/meta');
            $data = $response->json('data');
            $baseUrl = is_array($data) ? (string) ($data['static_base_url'] ?? '') : '';

            if ($baseUrl !== '') {
                $baseUrl = rtrim($baseUrl, '/');
                Cache::put('market_static_base_url', $baseUrl, 6 * 3600);

                return $baseUrl;
            }
        } catch (\Throwable $e) {
            Log::warning('获取托管服务静态接口地址失败：' . $e->getMessage());
        }

        return '';
    }

    /**
     * 读取托管服务静态接口 JSON（如 static/market/apps.json）
     *
     * @return array<string,mixed>|null
     */
    protected function fetchStaticJson(string $file): ?array
    {
        $baseUrl = $this->getStaticBaseUrl();
        if ($baseUrl === '') {
            return null;
        }

        try {
            $response = $this->httpClient()->timeout(20)->get($baseUrl . '/' . ltrim($file, '/'));

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();

            return is_array($json) ? $json : null;
        } catch (\Throwable $e) {
            Log::warning('读取市场静态接口失败：' . $file . ' ' . $e->getMessage());

            return null;
        }
    }

    /**
     * 获取当前站点 site_key
     */
    protected function getSiteKey(): string
    {
        return (string) config('apps.site_key', '');
    }

    /**
     * 获取当前站点域名
     */
    protected function getSiteDomain(): string
    {
        return request()->getHost();
    }

    /**
     * 获取站点注册状态（含域名一致性校验）
     *
     * 检查本地 CMSPRO_SITE_KEY 是否存在，并远程校验与服务端的域名是否一致。
     */
    public function getSiteStatus(): array
    {
        $siteKey = $this->getSiteKey();
        $domain = $this->getSiteDomain();
        $marketEnabled = (bool) config('apps.market.enabled');

        $data = [
            'registered' => !empty($siteKey),
            'domain' => $domain,
            'site_key' => $siteKey ? substr($siteKey, 0, 8) . '***' : '',
        ];

        // 有 site_key 时，远程校验域名一致性
        if (!empty($siteKey) && $marketEnabled) {
            try {
                $response = $this->httpClient()
                    ->get($this->getApiUrl() . '/api/market/site/check', [
                        'site_key' => $siteKey,
                        'domain' => $domain,
                        'cmspro_version' => $this->getCmsproVersion(),
                    ]);

                $result = $response->json();

                if (isset($result['code']) && $result['code'] === 0 && isset($result['data'])) {
                    $data['remote_domain'] = $result['data']['domain'] ?? '';
                    $data['domain_match'] = $this->normalizeDomain($result['data']['domain'] ?? '') === $this->normalizeDomain($domain);
                    $data['remote_registered'] = $result['data']['registered'] ?? false;
                }
            } catch (\Throwable $e) {
                Log::warning('站点状态远程校验失败', ['error' => $e->getMessage()]);
            }
        }

        return ApiResponse::success($data);
    }

    /**
     * 远程注册站点（调用 v5.cmspro.cn 的 /api/market/site/register）
     *
     * 传递本地域名和 CMSPRO_SITE_KEY 到服务端。
     * 服务端逻辑：
     *   - site_key 不存在 → 直接注册（无需验证）
     *   - site_key 存在且域名一致 → 更新活跃时间
     *   - site_key 存在但域名不一致 → HTTP 反向验证，失败返回 verify_failed
     *
     * @param bool $force 人工确认模式，跳过 HTTP 反向验证（内网环境使用）
     */
    public function registerSite(bool $force = false): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        $domain = $this->getSiteDomain();
        $siteKey = $this->getSiteKey();

        if (empty($siteKey)) {
            // 本地无 site_key，先生成一个
            $siteKey = bin2hex(random_bytes(16));
            $this->writeEnvKey('CMSPRO_SITE_KEY', $siteKey);
        }

        try {
            $params = [
                'domain' => $domain,
                'site_key' => $siteKey,
                'cmspro_version' => $this->getCmsproVersion(),
            ];
            if ($force) {
                $params['force'] = true;
            }

            $response = $this->httpClient()
                ->post($this->getApiUrl() . '/api/market/site/register', $params);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0 && isset($result['data'])) {
                // 检查是否需要人工确认（verify_failed）
                if (!empty($result['data']['verify_failed'])) {
                    return ApiResponse::success([
                        'verify_failed' => true,
                        'old_domain' => $result['data']['old_domain'] ?? '',
                        'new_domain' => $result['data']['new_domain'] ?? $domain,
                        'site_key' => $siteKey,
                    ], $result['message'] ?? '域名验证失败，可能是内网环境');
                }

                // 注册成功
                $remoteSiteKey = $result['data']['site_key'] ?? $siteKey;

                // 如果服务端返回的 site_key 与本地不同，更新 .env
                if ($remoteSiteKey !== $siteKey) {
                    $this->writeEnvKey('CMSPRO_SITE_KEY', $remoteSiteKey);
                }

                return ApiResponse::success([
                    'site_key' => $remoteSiteKey,
                    'auto_written' => true,
                    'is_new' => $result['data']['is_new'] ?? false,
                    'verified' => $result['data']['verified'] ?? true,
                ], '站点注册成功，site_key 已同步，请重启服务使配置生效');
            }

            return ApiResponse::error(50009, $result['message'] ?? '注册失败');
        } catch (\Throwable $e) {
            Log::error('站点注册失败', ['error' => $e->getMessage()]);
            return ApiResponse::error(50012, '连接市场服务端失败');
        }
    }

    /**
     * 将本地 site_key 同步到服务端（域名变更后使用）
     *
     * 当本地域名与服务端记录不一致时，用户可选择将本地信息同步到服务端。
     */
    public function syncSiteIdentity(): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        $domain = $this->getSiteDomain();
        $siteKey = $this->getSiteKey();

        if (empty($siteKey)) {
            return ApiResponse::error(50012, '本地无 CMSPRO_SITE_KEY，请先注册站点');
        }

        try {
            $response = $this->httpClient()
                ->post($this->getApiUrl() . '/api/market/site/register', [
                    'domain' => $domain,
                    'site_key' => $siteKey,
                    'cmspro_version' => $this->getCmsproVersion(),
                ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return ApiResponse::success([], '站点身份已同步到服务端');
            }

            return ApiResponse::error(50009, $result['message'] ?? '同步失败');
        } catch (\Throwable $e) {
            Log::error('站点身份同步失败', ['error' => $e->getMessage()]);
            return ApiResponse::error(50012, '连接市场服务端失败');
        }
    }

    /**
     * 写入/更新 .env 文件中的指定配置项
     *
     * @param string $key   配置键名（如 CMSPRO_SITE_KEY）
     * @param string $value 配置值
     * @return bool 是否写入成功
     */
    protected function writeEnvKey(string $key, string $value): bool
    {
        $envPath = base_path('.env');

        if (!file_exists($envPath) || !is_writable($envPath)) {
            Log::warning('.env 文件不可写', ['path' => $envPath]);
            return false;
        }

        $content = file_get_contents($envPath);
        $pattern = '/^' . preg_quote($key, '/') . '=.*/m';
        $replacement = $key . '=' . $value;

        if (preg_match($pattern, $content)) {
            // 已存在，替换
            $content = preg_replace($pattern, $replacement, $content);
        } else {
            // 不存在，追加
            $content = rtrim($content) . "\n" . $replacement . "\n";
        }

        $result = file_put_contents($envPath, $content);

        if ($result !== false) {
            Log::info('已写入 .env 配置', ['key' => $key]);

            // 立即更新运行时 config 值，无需重启即可生效
            if ($key === 'CMSPRO_SITE_KEY') {
                config(['apps.site_key' => $value]);
            }

            // 清除配置缓存，使下次请求读取新值
            try {
                \Illuminate\Support\Facades\Artisan::call('config:clear');
            } catch (\Throwable $e) {
                // 缓存清除失败不影响主流程
            }
        }

        return $result !== false;
    }

    /**
     * 远程创建购买订单（调用 v5.cmspro.cn 的 /api/market/purchase/create）
     *
     * v5.cmspro.cn 的 MarketApiController::createPurchase 会：
     * 1. 校验 site_key、应用存在性和价格
     * 2. 调用 Onlinepay 创建支付订单（type=recharge）
     * 3. 返回支付二维码供前端展示
     */
    public function createPurchase(array $data): array
    {
        if (!config('apps.market.enabled')) {
            Log::warning('应用市场未启用');
            return ApiResponse::error(50012, '应用市场未启用');
        }

        $siteKey = $this->getSiteKey();
        if (empty($siteKey)) {
            Log::warning('站点未注册，site_key为空', ['siteKey' => $siteKey]);
            return ApiResponse::error(50009, '站点未注册，请先在系统设置中注册站点');
        }

        $requestData = array_merge($data, ['site_key' => $siteKey]);
        $apiUrl = $this->getApiUrl() . '/api/market/purchase/create';
        
        Log::info('创建购买订单请求开始', [
            'api_url' => $apiUrl,
            'request_data_keys' => array_keys($requestData),
            'request_data' => $requestData,
            'site_key_prefix' => $siteKey ? substr($siteKey, 0, 8) . '***' : 'N/A'
        ]);

        try {
            $response = $this->httpClient()
                ->timeout(30)
                ->post($apiUrl, $requestData);

            $responseStatus = $response->status();
            $responseBody = $response->body();
            $result = $response->json() ?: [];
            
            Log::info('创建购买订单响应', [
                'status_code' => $responseStatus,
                'response_body' => $responseBody,
                'result' => $result
            ]);

            if ($responseStatus === 200 || $responseStatus === 201) {
                if (isset($result['code']) && $result['code'] === 0) {
                    Log::info('创建购买订单成功', ['request_id' => $result['data']['id'] ?? 'N/A']);
                    return ApiResponse::success($result['data'] ?? []);
                }

                Log::warning('创建购买订单失败', [
                    'error_code' => $result['code'] ?? 'N/A',
                    'error_message' => $result['message'] ?? '未知错误'
                ]);
                return ApiResponse::error(
                    $result['code'] ?? 50008,
                    $result['message'] ?? '创建购买订单失败'
                );
            } else {
                Log::error('创建购买订单HTTP错误', [
                    'http_status' => $responseStatus,
                    'response_body' => $responseBody
                ]);
                return ApiResponse::error(50008, 'HTTP {$responseStatus}请求错误：' . $responseBody);
            }
        } catch (\Throwable $e) {
            Log::error('远程创建购买订单异常', [
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'trace' => $e->getTraceAsString(),
                'request_url' => $apiUrl,
                'request_data' => $requestData
            ]);
            return ApiResponse::error(50012, '连接市场服务端失败：' . $e->getMessage());
        }
    }

    /**
     * 远程查询购买订单状态
     */
    public function queryPurchase(string $outTradeNo): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        $siteKey = $this->getSiteKey();
        if (empty($siteKey)) {
            return ApiResponse::error(50009, '站点未注册');
        }

        try {
            $response = $this->httpClient()
                ->get($this->getApiUrl() . '/api/market/purchase/query', [
                    'site_key' => $siteKey,
                    'out_trade_no' => $outTradeNo,
                ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return ApiResponse::success($result['data'] ?? []);
            }

            return ApiResponse::error(
                $result['code'] ?? 50008,
                $result['message'] ?? '查询失败'
            );
        } catch (\Throwable $e) {
            Log::error('远程查询购买订单失败', ['error' => $e->getMessage()]);
            return ApiResponse::error(50012, '连接市场服务端失败');
        }
    }

    /**
     * 远程获取已购买应用列表
     */
    public function getPurchasedApps(): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        $siteKey = $this->getSiteKey();
        if (empty($siteKey)) {
            // 站点未注册时返回空列表，不阻断页面加载
            return ApiResponse::success([]);
        }

        try {
            $response = $this->httpClient()
                ->get($this->getApiUrl() . '/api/market/purchased', [
                    'site_key' => $siteKey,
                ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                $data = $result['data'] ?? [];
                // 归一化：兼容远程返回纯字符串数组 ['cmspro.opencode']
                // 和对象数组 [{'app_id': 'cmspro.opencode'}] 两种格式
                if (!empty($data) && is_string($data[0] ?? null)) {
                    $data = array_map(fn ($id) => ['app_id' => $id], $data);
                }
                // 过滤掉 app_id 为空的脏数据
                $data = array_values(array_filter($data, fn ($item) => !empty($item['app_id'])));
                return ApiResponse::success($data);
            }

            return ApiResponse::success([]);
        } catch (\Throwable $e) {
            Log::error('远程获取已购买应用列表失败', ['error' => $e->getMessage()]);
            return ApiResponse::success([]);
        }
    }
}