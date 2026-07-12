<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Version;
use App\Apps\Boxcode\Models\Software;

class VersionService
{
    public function store(array $data): array
    {
        $software = Software::find($data['software_id']);
        if (!$software) {
            return ['code' => 41101, 'msg' => '软件不存在'];
        }

        $existing = Version::where('software_id', $data['software_id'])
            ->where('version', $data['version'])
            ->first();

        if ($existing) {
            return ['code' => 41102, 'msg' => '该版本号已存在'];
        }

        $version = Version::create($data);
        return ['code' => 0, 'msg' => '版本发布成功', 'data' => $version];
    }

    public function update(int $id, array $data): array
    {
        $version = Version::find($id);
        if (!$version) {
            return ['code' => 41103, 'msg' => '版本不存在'];
        }

        unset($data['version']);
        unset($data['software_id']);

        $version->update($data);
        return ['code' => 0, 'msg' => '更新成功', 'data' => $version];
    }

    public function delist(int $id, string $reason): array
    {
        $version = Version::find($id);
        if (!$version) {
            return ['code' => 41103, 'msg' => '版本不存在'];
        }

        $version->update([
            'status' => 'delisted',
            'delist_reason' => $reason,
        ]);

        // 通知软件开发者/提交者
        $software = $version->software;
        if ($software) {
            $userId = $software->developer->user_id ?? $software->submitter_id;
            if ($userId) {
                $notificationService = app(\App\Apps\Boxcode\Services\NotificationService::class);
                $notificationService->sendToUser(
                    $userId,
                    'version_delisted',
                    '版本下架通知',
                    "软件「{$software->name}」的版本 {$version->version} 已被下架。原因：{$reason}"
                );
            }
        }

        return ['code' => 0, 'msg' => '版本已下架'];
    }
}
