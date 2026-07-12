<?php

namespace App\Apps\Versionsvr\Services;

use App\Apps\Versionsvr\Models\SystemVersion;
use App\Http\Responses\ApiResponse;
use App\Enums\Status;
use Illuminate\Support\Facades\File;

class VersionService
{
    public function getVersions(array $params): array
    {
        $query = SystemVersion::orderBy('id', 'desc');

        if (!empty($params['from_version'])) {
            $query->where('from_version', $params['from_version']);
        }

        if (!empty($params['to_version'])) {
            $query->where('to_version', $params['to_version']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', intval($params['status']));
        }

        $perPage = intval($params['limit'] ?? $params['per_page'] ?? 15);
        $page = intval($params['page'] ?? 1);
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return ApiResponse::paginate($paginator);
    }

    public function storeVersion(array $data): array
    {
        if (SystemVersion::where('from_version', $data['from_version'])
            ->where('to_version', $data['to_version'])
            ->exists()
        ) {
            return ApiResponse::error(50005, '该版本升级路径已存在');
        }

        $data['operator_id'] = auth('admin')->id();
        $version = SystemVersion::create($data);

        return ApiResponse::success($version, '创建成功');
    }

    public function updateVersion(int $id, array $data): array
    {
        $version = SystemVersion::find($id);

        if (!$version) {
            return ApiResponse::error(50006, '版本记录不存在');
        }

        $updateData = [];
        $fields = ['changelog', 'require_php', 'require_cmspro', 'package_path', 'package_size', 'checksum', 'program_package_path', 'program_package_size'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        $version->update($updateData);

        return ApiResponse::success($version, '更新成功');
    }

    public function destroyVersion(int $id): array
    {
        $version = SystemVersion::find($id);

        if (!$version) {
            return ApiResponse::error(50006, '版本记录不存在');
        }

        if ($version->package_path && File::exists($version->package_path)) {
            File::delete($version->package_path);
        }

        if ($version->program_package_path && File::exists($version->program_package_path)) {
            File::delete($version->program_package_path);
        }

        $version->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function publishVersion(int $id): array
    {
        $version = SystemVersion::find($id);

        if (!$version) {
            return ApiResponse::error(50006, '版本记录不存在');
        }

        if ($version->status === Status::ENABLED) {
            return ApiResponse::error(50007, '该版本已发布');
        }

        $version->update(['status' => Status::ENABLED]);

        return ApiResponse::success($version, '发布成功');
    }

    public function unpublishVersion(int $id): array
    {
        $version = SystemVersion::find($id);

        if (!$version) {
            return ApiResponse::error(50006, '版本记录不存在');
        }

        if ($version->status !== Status::ENABLED) {
            return ApiResponse::error(50007, '该版本未发布');
        }

        $version->update(['status' => Status::DISABLED]);

        return ApiResponse::success($version, '已取消发布');
    }

    public function uploadPackage($file, string $fromVersion, string $toVersion): array
    {
        $packagesDir = storage_path('app_versionsvr/packages');
        if (!File::isDirectory($packagesDir)) {
            File::makeDirectory($packagesDir, 0755, true);
        }

        $fileName = "cmspro-{$fromVersion}-to-{$toVersion}.zip";
        $targetPath = $packagesDir . '/' . $fileName;
        $file->move($packagesDir, $fileName);

        $zip = new \ZipArchive;
        if ($zip->open($targetPath) !== true) {
            @unlink($targetPath);
            return ApiResponse::error(50001, '无效的ZIP文件');
        }

        $upgradeIndex = $zip->locateName('upgrade.json', \ZipArchive::FL_NOCASE);
        if ($upgradeIndex === false) {
            $zip->close();
            @unlink($targetPath);
            return ApiResponse::error(50002, '升级包中缺少 upgrade.json');
        }

        $zip->close();

        $checksum = 'sha256:' . hash_file('sha256', $targetPath);
        $packageSize = filesize($targetPath);

        return ApiResponse::success([
            'package_path' => $targetPath,
            'package_size' => $packageSize,
            'checksum' => $checksum,
        ]);
    }

    public function downloadPackage(string $from, string $to)
    {
        $version = SystemVersion::where('from_version', $from)
            ->where('to_version', $to)
            ->where('status', Status::ENABLED)
            ->first();

        if (!$version) {
            return response()->json(ApiResponse::error(50006, '版本记录不存在'));
        }

        if ($version->package_path && File::exists($version->package_path)) {
            $fileName = "cmspro-{$from}-to-{$to}.zip";
            return response()->download($version->package_path, $fileName, [
                'Content-Type' => 'application/zip',
            ]);
        }

        return response()->json(ApiResponse::error(50001, '升级包不可用'), 404);
    }

    /**
     * 上传程序包（完整系统安装包）
     */
    public function uploadProgramPackage($file, string $toVersion): array
    {
        $packagesDir = storage_path('app_versionsvr/programs');
        if (!File::isDirectory($packagesDir)) {
            File::makeDirectory($packagesDir, 0755, true);
        }

        $fileName = "cmspro-{$toVersion}-program.zip";
        $targetPath = $packagesDir . '/' . $fileName;

        // 同版本程序包已存在则覆盖
        if (File::exists($targetPath)) {
            File::delete($targetPath);
        }

        $file->move($packagesDir, $fileName);

        $packageSize = filesize($targetPath);

        return ApiResponse::success([
            'program_package_path' => $targetPath,
            'program_package_size' => $packageSize,
        ]);
    }

    /**
     * 下载程序包（完整系统安装包）
     */
    public function downloadProgramPackage(string $toVersion)
    {
        $version = SystemVersion::where('to_version', $toVersion)
            ->where('status', Status::ENABLED)
            ->first();

        if (!$version) {
            return response()->json(ApiResponse::error(50006, '版本记录不存在'));
        }

        if ($version->program_package_path && File::exists($version->program_package_path)) {
            $fileName = "cmspro-{$toVersion}-program.zip";
            return response()->download($version->program_package_path, $fileName, [
                'Content-Type' => 'application/zip',
            ]);
        }

        return response()->json(ApiResponse::error(50001, '程序包不可用'), 404);
    }
}
