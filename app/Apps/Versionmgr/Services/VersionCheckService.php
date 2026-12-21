<?php

namespace App\Apps\Versionmgr\Services;

use App\Apps\Versionmgr\Models\SkipRecord;
use App\Apps\Versionmgr\Models\UpgradePackage;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VersionCheckService
{
    protected function getApiUrl(): string
    {
        return rtrim(config('apps.market.api_url'), '/');
    }

    protected function getCacheTtl(): int
    {
        return config('apps.market.cache_ttl', 3600);
    }

    public function getCurrentVersion(): array
    {
        try {
            $current = \App\Apps\Versionmgr\Models\SystemVersion::getCurrentVersion();
        } catch (\Throwable $e) {
            Log::warning('获取当前版本失败', ['error' => $e->getMessage()]);
            $current = null;
        }

        if (!$current) {
            return ApiResponse::success([
                'version' => config('app.version', '5.0.1'),
                'build' => date('Ymd'),
                'install_time' => null,
                'changelog' => '初始版本',
            ]);
        }

        // 更新日志统一从版本服务器动态拉取，避免展示本地压缩包内可能乱码的内容。
        // 服务器无对应版本记录时置空，由视图显示占位符。
        $changelogMap = $this->fetchChangelogMap([$current->version]);

        return ApiResponse::success([
            'version' => $current->version,
            'build' => $current->build,
            'install_time' => $current->create_time?->format('Y-m-d H:i:s'),
            'changelog' => $changelogMap[$current->version] ?? '',
        ]);
    }

    public function checkUpdate(): array
    {
        try {
            $current = \App\Apps\Versionmgr\Models\SystemVersion::getCurrentVersion();
        } catch (\Throwable $e) {
            Log::warning('获取当前版本失败', ['error' => $e->getMessage()]);
            $current = null;
        }
        $currentVersion = $current ? $current->version : config('app.version', '5.0.1');
        $currentBuild = $current ? $current->build : '';

        try {
            $latestInfo = $this->fetchLatestVersion();

            if (!$latestInfo) {
                return ApiResponse::success([
                    'has_update' => false,
                    'current_version' => $currentVersion,
                    'current_build' => $currentBuild,
                    'latest_version' => $currentVersion,
                    'latest_build' => $currentBuild,
                    'upgrade_path' => [],
                    'changelog' => '',
                    'is_skipped' => false,
                    'packages_ready' => true,
                ]);
            }

            $hasUpdate = version_compare($latestInfo['version'], $currentVersion, '>');
            if (!$hasUpdate) {
                return ApiResponse::success([
                    'has_update' => false,
                    'current_version' => $currentVersion,
                    'current_build' => $currentBuild,
                    'latest_version' => $currentVersion,
                    'latest_build' => $currentBuild,
                    'upgrade_path' => [],
                    'changelog' => '',
                    'is_skipped' => false,
                    'packages_ready' => true,
                ]);
            }

            $upgradePath = $this->calculateUpgradePath($currentVersion, $latestInfo['version']);

            $isSkipped = SkipRecord::isSkipped($latestInfo['version'], $latestInfo['build'] ?? '');

            $packagesReady = $this->checkPackagesReady($upgradePath);

            $changelog = $this->collectChangelog($upgradePath);

            return ApiResponse::success([
                'has_update' => true,
                'current_version' => $currentVersion,
                'current_build' => $currentBuild,
                'latest_version' => $latestInfo['version'],
                'latest_build' => $latestInfo['build'] ?? '',
                'upgrade_path' => $upgradePath,
                'changelog' => $changelog,
                'is_skipped' => $isSkipped,
                'packages_ready' => $packagesReady,
            ]);
        } catch (\Throwable $e) {
            Log::error('版本检查失败', ['error' => $e->getMessage()]);
            return ApiResponse::error(60011, '远程版本服务不可用');
        }
    }

    public function calculateUpgradePath(string $fromVersion, string $toVersion): array
    {
        $path = [];
        $current = $fromVersion;

        $remoteSteps = $this->fetchUpgradeSteps($fromVersion, $toVersion);

        foreach ($remoteSteps as $step) {
            $localPackage = UpgradePackage::findByVersions($step['from_version'], $step['to_version']);
            $path[] = [
                'from' => $step['from_version'],
                'to' => $step['to_version'],
                'build' => $step['build'] ?? '',
                'changelog' => $step['changelog'] ?? '',
                'download_url' => $step['download_url'] ?? '',
                'available' => true,
                'source' => $localPackage ? 'local' : 'remote',
            ];
            $current = $step['to_version'];
        }

        return $path;
    }

    public function getUpgradePathDetail(string $targetVersion): array
    {
        try {
            $current = \App\Apps\Versionmgr\Models\SystemVersion::getCurrentVersion();
        } catch (\Throwable $e) {
            Log::warning('获取当前版本失败', ['error' => $e->getMessage()]);
            $current = null;
        }
        $currentVersion = $current ? $current->version : config('app.version', '5.0.1');

        $path = $this->calculateUpgradePath($currentVersion, $targetVersion);

        $missingPackages = [];
        foreach ($path as $step) {
            if ($step['source'] === 'remote' && !$step['download_url']) {
                $missingPackages[] = $step['from'] . ' �?' . $step['to'];
            }
        }

        return ApiResponse::success([
            'from_version' => $currentVersion,
            'target_version' => $targetVersion,
            'path' => $path,
            'all_available' => empty($missingPackages),
            'missing_packages' => $missingPackages,
        ]);
    }

    /**
     * 批量获取指定目标版本的更新日志。
     *
     * 从版本服务器动态拉取权威 changelog，避免展示本地压缩包内可能乱码的内容。
     * 结果按 5 分钟缓存，降低服务器不可达时的请求开销。
     *
     * @param  array<int, string>  $versions  目标版本号列表
     * @return array<string, string>  版本号 => changelog 映射，未命中的版本不包含在内
     */
    public function fetchChangelogMap(array $versions): array
    {
        $versions = array_values(array_unique(array_filter(array_map('strval', $versions))));

        if (empty($versions) || !config('apps.market.enabled')) {
            return [];
        }

        sort($versions);
        $cacheKey = 'versionmgr_changelogs_' . md5(implode(',', $versions));

        return Cache::remember($cacheKey, 300, function () use ($versions) {
            try {
                $response = Http::withOptions(['verify' => false])
                    ->withHeaders(['Accept' => 'application/json'])
                    ->get($this->getApiUrl() . '/api/versionsvr/changelogs', [
                        'versions' => implode(',', $versions),
                    ]);

                if (!$response->successful()) {
                    return [];
                }

                $json = $response->json();
                $data = $json['data'] ?? [];

                return is_array($data) ? $data : [];
            } catch (\Throwable $e) {
                Log::warning('获取更新日志失败', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    protected function fetchLatestVersion(): ?array
    {
        if (!config('apps.market.enabled')) {
            return null;
        }

        return Cache::remember('versionmgr_latest', $this->getCacheTtl(), function () {
            try {
                $response = Http::withOptions(['verify' => false])
                    ->withHeaders(['Accept' => 'application/json'])
                    ->get($this->getApiUrl() . '/api/versionsvr/latest');

                if (!$response->successful()) {
                    return $this->fetchStaticLatest();
                }

                $json = $response->json();
                $data = $json['data'] ?? null;

                return is_array($data) ? $data : $this->fetchStaticLatest();
            } catch (\Throwable $e) {
                Log::error('获取最新版本失败', ['error' => $e->getMessage()]);
                return $this->fetchStaticLatest();
            }
        });
    }

    /**
     * 静态接口降级：最新版本（static/versionsvr/latest.json）
     */
    protected function fetchStaticLatest(): ?array
    {
        $json = $this->fetchStaticJson('static/versionsvr/latest.json');
        $data = $json['data'] ?? null;

        if (! is_array($data) || empty($data)) {
            return null;
        }

        return [
            'version' => (string) ($data['version'] ?? $data['to_version'] ?? ''),
            'build' => (string) ($data['build'] ?? ''),
            'changelog' => (string) ($data['changelog'] ?? ''),
            'release_date' => $data['release_date'] ?? null,
            'download_url' => (string) ($data['download_url'] ?? ''),
        ];
    }

    protected function fetchUpgradeSteps(string $fromVersion, string $toVersion): array
    {
        if (!config('apps.market.enabled')) {
            return [];
        }

        $cacheKey = "versionmgr_steps_{$fromVersion}_{$toVersion}";

        return Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($fromVersion, $toVersion) {
            try {
                $response = Http::withOptions(['verify' => false])
                    ->withHeaders(['Accept' => 'application/json'])
                    ->get($this->getApiUrl() . '/api/versionsvr/steps', [
                        'from' => $fromVersion,
                        'to' => $toVersion,
                    ]);

                if (!$response->successful()) {
                    return $this->fetchStaticSteps($fromVersion, $toVersion);
                }

                $json = $response->json();
                $data = $json['data'] ?? [];

                return is_array($data) && ! empty($data)
                    ? $data
                    : $this->fetchStaticSteps($fromVersion, $toVersion);
            } catch (\Throwable $e) {
                Log::error('获取升级步骤失败', ['error' => $e->getMessage()]);

                return $this->fetchStaticSteps($fromVersion, $toVersion);
            }
        });
    }

    /**
     * 静态接口降级：从 versions.json 的已发布升级记录本地链式计算升级路径
     *
     * @return array<int,array<string,mixed>>
     */
    protected function fetchStaticSteps(string $fromVersion, string $toVersion): array
    {
        $json = $this->fetchStaticJson('static/versionsvr/versions.json');
        $items = is_array($json['data'] ?? null) ? $json['data'] : [];

        if (empty($items)) {
            return [];
        }

        $path = [];
        $current = $fromVersion;
        $guard = 0;

        while ($current !== $toVersion && $guard++ < 30) {
            $next = null;

            foreach ($items as $item) {
                if ((string) ($item['from_version'] ?? '') === $current) {
                    $next = $item;
                    break;
                }
            }

            if (! is_array($next)) {
                return [];
            }

            if ((string) ($next['download_url'] ?? '') === '' && (string) ($next['fallback_url'] ?? '') !== '') {
                $next['download_url'] = (string) $next['fallback_url'];
            }

            $path[] = $next;
            $current = (string) ($next['to_version'] ?? '');
        }

        return $current === $toVersion ? $path : [];
    }

    /**
     * 从静态版本清单中解析指定升级步骤的 CDN 直链
     *
     * 官方版本接口停用或下架某个升级包后，下载端点会返回错误，
     * 但对象存储上的升级包文件与静态清单仍然可用，可据此作为下载兜底通道。
     */
    public function resolveStaticDownloadUrl(string $fromVersion, string $toVersion): string
    {
        foreach ($this->fetchStaticSteps($fromVersion, $toVersion) as $step) {
            if ((string) ($step['from_version'] ?? '') !== $fromVersion
                || (string) ($step['to_version'] ?? '') !== $toVersion) {
                continue;
            }

            $url = (string) ($step['download_url'] ?? '');
            if ($url !== '' && ! preg_match('#^https?://#i', $url)) {
                $url = rtrim(config('apps.market.api_url'), '/') . '/' . ltrim($url, '/');
            }

            return $url;
        }

        return '';
    }

    /**
     * 托管服务静态接口基地址（官方接口下发并缓存，故障时沿用缓存值）
     */
    protected function getStaticBaseUrl(): string
    {
        $cached = Cache::get('versionmgr_static_base_url');
        if (is_string($cached) && $cached !== '') {
            return rtrim($cached, '/');
        }

        try {
            $response = Http::withOptions(['verify' => false, 'timeout' => 10])
                ->withHeaders(['Accept' => 'application/json'])
                ->get($this->getApiUrl() . '/api/hosting/meta');
            $data = $response->json('data');
            $baseUrl = is_array($data) ? (string) ($data['static_base_url'] ?? '') : '';

            if ($baseUrl !== '') {
                $baseUrl = rtrim($baseUrl, '/');
                Cache::put('versionmgr_static_base_url', $baseUrl, 6 * 3600);

                return $baseUrl;
            }
        } catch (\Throwable $e) {
            Log::warning('获取托管服务静态接口地址失败：' . $e->getMessage());
        }

        return '';
    }

    /**
     * 读取托管服务静态接口 JSON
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
            $response = Http::withOptions(['verify' => false, 'timeout' => 20])
                ->withHeaders(['Accept' => 'application/json'])
                ->get($baseUrl . '/' . ltrim($file, '/'));

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();

            return is_array($json) ? $json : null;
        } catch (\Throwable $e) {
            Log::warning('读取版本服务静态接口失败：' . $file . ' ' . $e->getMessage());

            return null;
        }
    }

    protected function checkPackagesReady(array $upgradePath): bool
    {
        foreach ($upgradePath as $step) {
            if ($step['source'] === 'remote' && empty($step['download_url'])) {
                return false;
            }
        }
        return true;
    }

    protected function collectChangelog(array $upgradePath): string
    {
        $logs = [];
        foreach ($upgradePath as $step) {
            if (!empty($step['changelog'])) {
                $logs[] = $step['to'] . ': ' . $step['changelog'];
            }
        }
        return implode("\n", $logs);
    }

    public function skipVersion(string $version, string $build): array
    {
        $exists = SkipRecord::where('version', $version)->where('build', $build)->exists();
        if (!$exists) {
            SkipRecord::create([
                'version' => $version,
                'build' => $build,
                'operator_id' => auth('admin')->id(),
            ]);
        }

        return ApiResponse::success(null, '已跳过此版本提醒');
    }
}
