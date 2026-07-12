<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\DownloadLog;
use App\Apps\Boxcode\Models\Software;
use App\Apps\Boxcode\Models\Version;
use Illuminate\Support\Facades\Request;

class DownloadService
{
    public function track(array $data): array
    {
        $software = Software::find($data['software_id']);
        if (!$software) {
            return ['code' => 40701, 'msg' => '软件不存在'];
        }

        $type = $data['type'] ?? 'binary';

        DownloadLog::create([
            'software_id' => $data['software_id'],
            'version_id' => $data['version_id'] ?? null,
            'type' => $type,
            'platform' => $data['platform'] ?? null,
            'ip' => Request::ip(),
            'user_id' => $data['user_id'] ?? null,
        ]);

        if ($type === 'binary') {
            Software::where('id', $data['software_id'])->increment('download_count');
        } else {
            Software::where('id', $data['software_id'])->increment('source_download_count');
        }

        // 获取实际下载 URL
        $downloadUrl = '';
        $versionId = $data['version_id'] ?? null;
        if ($versionId) {
            $version = Version::find($versionId);
            if ($version) {
                $downloadUrl = $type === 'source' ? ($version->source_url ?? '') : ($version->download_url ?? '');
            }
        }

        if (empty($downloadUrl)) {
            $version = $software->versions()->where('status', 'active')->orderBy('id', 'desc')->first();
            if ($version) {
                $downloadUrl = $type === 'source' ? ($version->source_url ?? '') : ($version->download_url ?? '');
            }
        }

        return ['code' => 0, 'msg' => '记录成功', 'data' => ['url' => $downloadUrl]];
    }
}
