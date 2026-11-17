<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/**
 * 附件大文件分片上传服务
 *
 * 只负责分片会话的生命周期：大小计算、前置校验、会话创建与续传扫描、
 * 分片落盘、流式合并、临时目录与僵尸会话清理。
 * 入库逻辑完全委托 AttachmentService::upload()——合并产物以 UploadedFile
 * testMode 构造后交给它，避免出现第二套入库实现（扩展名/大小校验、md5 去重、
 * 目录规则含 app_id 隔离、上传回溯、before/after_upload 钩子全部自动复用）。
 *
 * 本类不含任何 HTTP 层逻辑（不读 $request），参数由控制器解析后传入。
 */
class ChunkUploadService
{
    /** 临时根目录，相对 storage_path()；storage/app/.gitignore 的 * 规则已将其排除出版本库 */
    protected const CHUNK_ROOT = 'app/upload-chunks';

    /** 分片会话有效期（秒），meta.json.ts 超过该时长视为僵尸目录清理 */
    protected const SESSION_TTL = 86400;

    /** 各类型分片大小上限（MB），平衡片数与单请求开销 */
    protected const CATEGORY_CHUNK_CAP_MB = [
        'image' => 2,
        'file' => 4,
        'video' => 4,
    ];

    /** PHP 未设体积上限时的兜底安全分片（MB） */
    protected const FALLBACK_CHUNK_MB = 8;

    /** upload_id 白名单：仅十六进制、16~64 位，杜绝目录穿越 */
    protected const UPLOAD_ID_PATTERN = '/^[a-f0-9]{16,64}$/';

    protected AttachmentService $attachmentService;

    public function __construct(AttachmentService $attachmentService)
    {
        $this->attachmentService = $attachmentService;
    }

    /**
     * 计算指定类型的分片字节数
     *
     * 取「PHP post_max_size / upload_max_filesize 较小值的一半（向下取整到 MB）」
     * 与「类型上限」的较小者，确保单片请求体远小于 PHP 限制，不会被丢弃。
     */
    public function calculateChunkSize(string $category): int
    {
        $capMb = self::CATEGORY_CHUNK_CAP_MB[$category] ?? 4;

        return min($this->safeChunkMb(), $capMb) * 1048576;
    }

    /**
     * 由 PHP 自身限制推导安全分片 MB 数
     *
     * 留 50% 余量给 multipart boundary 与其他表单字段开销。
     * nginx client_max_body_size 无法从 PHP 读取，需运维确认 ≥ 8M（见实现说明）。
     */
    protected function safeChunkMb(): int
    {
        $limits = array_filter([
            $this->parseIniSize((string) ini_get('post_max_size')),
            $this->parseIniSize((string) ini_get('upload_max_filesize')),
        ], fn ($value) => $value > 0);

        if ($limits === []) {
            return self::FALLBACK_CHUNK_MB;
        }

        return max(1, intdiv((int) floor(min($limits) * 0.5), 1048576));
    }

    /**
     * 解析 ini 体积字符串（100M / 2G / 1024K / 104857600）
     *
     * @return int 字节数；不限制（-1 或空）返回 0
     */
    protected function parseIniSize(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }

        $number = (int) $value;
        if ($number <= 0) {
            return 0;
        }

        $factors = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824];
        $factor = $factors[strtolower(substr($value, -1))] ?? 1;

        return $number * $factor;
    }
}
