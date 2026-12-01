<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\File;

/**
 * 应用包大文件分片上传服务
 *
 * 复用 ChunkUploadService 的分片会话生命周期（续传扫描、幂等落盘、流式合并、
 * 僵尸会话回收），仅替换两处业务出口：
 * - init 校验：只接受 .zip 应用包，大小上限为应用包专用档位（不读附件类型限额）；
 * - complete 入库：合并产物不进附件库，移动到 package_path 后交给
 *   AppInstallerService::installFromUploadedZip() 执行校验 + 安装/升级，
 *   响应结构与 /api/admin/apps/upload 完全一致。
 *
 * 分片大小沿用父类的 PHP 限制推导（post_max_size / upload_max_filesize 较小值
 * 的一半，向下取整到 MB，与 file 档位上限取小），与附件分片同一套最优分片算法。
 */
class AppPackageChunkUploadService extends ChunkUploadService
{
    /** 应用包大小上限（MB）：分片通道不受 PHP 单请求体积限制，仅作兜底防护 */
    protected const PACKAGE_MAX_SIZE_MB = 2048;

    protected AppInstallerService $installerService;

    public function __construct(AttachmentService $attachmentService, AppInstallerService $installerService)
    {
        parent::__construct($attachmentService);
        $this->installerService = $installerService;
    }

    /**
     * 应用包只允许 .zip：zip 返回专用类型名，白名单外扩展名一律拒绝
     *
     * 覆写父类的附件扩展名白名单——zip 虽在附件 file 白名单中，但应用包走
     * 独立的安装/升级出口，不能复用附件的类型判定与限额配置。
     */
    protected function resolveCategory(string $name): ?string
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'zip' ? 'package' : null;
    }

    /**
     * 应用包大小上限：固定 2GB 兜底（与附件类型限额配置无关）
     */
    protected function validateSizeLimit(string $category, int $size): ?array
    {
        if ($size > self::PACKAGE_MAX_SIZE_MB * self::BYTES_PER_MB) {
            return ApiResponse::error(40201, '应用包大小超过限制（最大 '.self::PACKAGE_MAX_SIZE_MB.'MB）');
        }

        return null;
    }

    /**
     * 合并产物交给安装器：校验 + 安装/升级，响应结构与 /api/admin/apps/upload 一致
     *
     * name 以 meta 为权威（init 阶段已校验 .zip 扩展名），此处再做 basename 归一，
     * 杜绝异常 meta 把合并产物写进 package_path 之外的层级。
     * installFromUploadedZip 无论成败都会删除包文件，故 here 无需清理 merged.bin
     * （move 之后源文件已不复存在，complete 的 finally 只需回收会话目录）。
     */
    protected function storeMergedFile(string $mergedPath, string $name, array $options): array
    {
        $packagePath = config('apps.package_path');
        if (! File::isDirectory($packagePath)) {
            File::makeDirectory($packagePath, 0755, true);
        }

        $target = $packagePath.'/'.basename($name);
        File::move($mergedPath, $target);

        return $this->installerService->installFromUploadedZip(
            $target,
            isset($options['app_id']) && $options['app_id'] !== '' ? (string) $options['app_id'] : null,
            $options['parent_menu_ids'] ?? []
        );
    }
}
