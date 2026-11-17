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

    /** 分片会话空闲有效期（秒）：meta.json 的文件 mtime 距今超过该时长视为僵尸会话回收 */
    protected const SESSION_TTL = 86400;

    /**
     * 孤儿目录（有目录、无 meta.json）的回收宽限期（秒）
     *
     * createSession 的「建目录」与「写 meta.json」之间存在微秒级窗口，若无条件回收，
     * 并发的另一次 init 会把这个刚建好的空目录当残骸删掉，受害请求随后写 meta 失败抛异常。
     * 取 60 秒的依据：Windows NTFS 出于性能考虑最多可能延迟约 15 秒更新目录 mtime，
     * 60 > 15 留足安全余量；同时不至于让「建目录后进程崩溃」的真残骸长期占用磁盘。
     */
    protected const ORPHAN_GRACE_SECONDS = 60;

    /** 各类型分片大小上限（MB），平衡片数与单请求开销 */
    protected const CATEGORY_CHUNK_CAP_MB = [
        'image' => 2,
        'file' => 4,
        'video' => 4,
    ];

    /** 未登记类型的分片上限（MB），兜底取常规文件档位 */
    protected const DEFAULT_CHUNK_CAP_MB = 4;

    /** PHP 未设体积上限时的兜底安全分片（MB） */
    protected const FALLBACK_CHUNK_MB = 8;

    /** 1MB 字节数，分片大小统一以 MB 为粒度对齐 */
    protected const BYTES_PER_MB = 1048576;

    /** 安全余量系数：单片只占 PHP 体积限制的一半，另一半留给 boundary 与其他表单字段 */
    protected const SAFETY_RATIO = 0.5;

    /**
     * upload_id 白名单：仅小写十六进制、16~64 位，杜绝目录穿越
     *
     * 前端生成 identifier 时必须输出小写（大写会全线 40201）。
     */
    protected const UPLOAD_ID_PATTERN = '/^[a-f0-9]{16,64}$/';

    /** 会话元信息文件名，存于会话目录内，是续传与合并的唯一权威数据源 */
    protected const META_FILE = 'meta.json';

    /** 分片文件扩展名，分片以「序号 + 该扩展名」命名（如 0.part、10.part） */
    protected const PART_EXTENSION = '.part';

    protected AttachmentService $attachmentService;

    public function __construct(AttachmentService $attachmentService)
    {
        $this->attachmentService = $attachmentService;
    }

    /**
     * 初始化分片会话，同时完成业务前置校验（尽早失败，避免传完才发现不合法）
     *
     * 校验顺序：清理僵尸会话 → 标识合法性 → 扩展名白名单 → 类型限额 →
     * 计算分片大小 → 判定通道。小文件（use_chunk=false）在任何建目录动作之前返回，
     * 保证不留任何残留。
     *
     * @return array ApiResponse 结构；成功时 data 含 use_chunk，
     *               use_chunk=true 时另含 upload_id / chunk_size / total_chunks / uploaded
     */
    public function init(string $name, int $size, string $identifier): array
    {
        // 僵尸会话回收随每次 init 顺带执行，无需额外定时任务
        $this->cleanupStale();

        if (! $this->isValidUploadId($identifier) || $size <= 0) {
            return ApiResponse::error(40201, '分片初始化参数不合法');
        }

        $category = $this->resolveCategory($name);
        if ($category === null) {
            return ApiResponse::error(40201, '不支持的文件类型');
        }

        $limitError = $this->validateSizeLimit($category, $size);
        if ($limitError !== null) {
            return $limitError;
        }

        $chunkSize = $this->calculateChunkSize($category);
        if ($size <= $chunkSize) {
            return ApiResponse::success(['use_chunk' => false]);
        }

        $base = [
            'name' => $name,
            'size' => $size,
            'identifier' => $identifier,
            'category' => $category,
        ];

        return ApiResponse::success($this->createSession($this->buildMeta($base, $chunkSize)));
    }

    /**
     * 由文件名解析类型；扩展名缺失或不在任何白名单内返回 null
     *
     * 复用 AttachmentService::getCategoryByExtension()，确保分片通道与单请求通道
     * 的类型判定永远一致（将来新增类型只需改一处）。
     */
    protected function resolveCategory(string $name): ?string
    {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        // 短路优化而非必要校验：配置项已用 array_filter 剔除空扩展名，
        // in_array('', $allowed, true) 必为 false，此处提前返回只为省一次配置读取
        if ($extension === '') {
            return null;
        }

        // 取 public 的 ForFrontend 版本以规避对 getUploadConfig() 的第二次可见性变更
        // （计划禁止改动该方法可见性）；代价是多算 3 个用不到的 *_max_size_mb
        $config = $this->attachmentService->getUploadConfigForFrontend();
        $allowed = array_merge(
            $config['image_extensions'],
            $config['file_extensions'],
            $config['video_extensions']
        );

        return in_array($extension, $allowed, true)
            ? $this->attachmentService->getCategoryByExtension($extension)
            : null;
    }

    /**
     * 按类型限额校验总大小；限额为 0 表示不限制
     *
     * @return array|null 超限时返回 ApiResponse 错误结构，合规返回 null
     */
    protected function validateSizeLimit(string $category, int $size): ?array
    {
        // 同 resolveCategory：用 public 的 ForFrontend 版本规避第二次可见性变更
        $config = $this->attachmentService->getUploadConfigForFrontend();
        $maxKb = (int) ($config[$category . '_max_size'] ?? 0);

        if ($maxKb > 0 && $size > $maxKb * 1024) {
            $maxMb = round($maxKb / 1024, 1);

            return ApiResponse::error(40201, "文件大小超过限制（最大 {$maxMb}MB）");
        }

        return null;
    }

    /**
     * upload_id 白名单校验：仅小写十六进制、16~64 位，杜绝 ../ 与绝对路径穿越
     */
    protected function isValidUploadId(string $uploadId): bool
    {
        return (bool) preg_match(self::UPLOAD_ID_PATTERN, $uploadId);
    }

    /**
     * 组装 meta.json 内容
     *
     * 收 $base（name / size / identifier / category）而非 5 个散参，以满足「参数 ≤ 4 个」规范；
     * ts 使用 Y-m-d H:i:s（项目日期时间规范，禁止 ISO 8601）。
     *
     * ⚠️ ts 只记录会话「创建」时间，仅供人工诊断（运维直接读 meta.json 能看出会话何时建立）。
     * 僵尸判定一律以 meta.json 的**文件 mtime** 为准，saveChunk 每次落盘都会 touch 刷新它。
     * 切勿把 ts 改回判据：一次上传若持续超过 SESSION_TTL，期间任何用户的 init 都会顺带
     * 把这个正在传输的会话当僵尸删掉，已传分片全丢。
     */
    protected function buildMeta(array $base, int $chunkSize): array
    {
        return [
            'name' => $base['name'],
            'size' => $base['size'],
            'identifier' => $base['identifier'],
            'total_chunks' => (int) ceil($base['size'] / $chunkSize),
            'chunk_size' => $chunkSize,
            'category' => $base['category'],
            'ts' => now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 创建或复用分片会话，返回 init 的 data 载荷
     *
     * 元信息（name + size）一致才复用已有分片实现续传；不一致说明标识碰撞或
     * 文件已变更，作废旧目录重建，避免把别人的分片合并进当前文件。
     */
    protected function createSession(array $meta): array
    {
        $uploadId = $meta['identifier'];
        $dir = $this->sessionDir($uploadId);
        $existing = $this->readMeta($uploadId);

        if ($this->isSameSession($existing, $meta)) {
            // 复用既有会话时必须回传 meta.json 里已落盘的分片参数，而非本次新算的值：
            // saveChunk / complete 全程以 meta.json 为权威，两次 init 之间运维调整 PHP
            // 上传限制会让响应与磁盘分叉，前端按新值切片必然错位，已传分片全部作废
            $chunkSize = (int) ($existing['chunk_size'] ?? $meta['chunk_size']);
            $totalChunks = (int) ($existing['total_chunks'] ?? $meta['total_chunks']);
            $uploaded = $this->scanUploaded($uploadId);
        } else {
            File::deleteDirectory($dir);
            File::makeDirectory($dir, 0755, true, true);
            File::put($dir.'/'.self::META_FILE, json_encode($meta, JSON_UNESCAPED_UNICODE));
            $chunkSize = $meta['chunk_size'];
            $totalChunks = $meta['total_chunks'];
            $uploaded = [];
        }

        return [
            'use_chunk' => true,
            'upload_id' => $uploadId,
            'chunk_size' => $chunkSize,
            'total_chunks' => $totalChunks,
            'uploaded' => $uploaded,
        ];
    }

    /**
     * 判断已有元信息是否与本次请求属同一文件
     */
    protected function isSameSession(?array $existing, array $meta): bool
    {
        return $existing !== null
            && ($existing['name'] ?? null) === $meta['name']
            && (int) ($existing['size'] ?? -1) === $meta['size'];
    }

    /**
     * 扫描会话目录内已落盘的分片序号（升序）
     */
    protected function scanUploaded(string $uploadId): array
    {
        $indexes = [];
        $pattern = $this->sessionDir($uploadId).'/*'.self::PART_EXTENSION;
        foreach (glob($pattern) ?: [] as $path) {
            $indexes[] = (int) basename($path, self::PART_EXTENSION);
        }
        sort($indexes);

        return $indexes;
    }

    /**
     * 读取会话元信息；会话不存在或 meta.json 损坏时返回 null
     */
    protected function readMeta(string $uploadId): ?array
    {
        if (! $this->isValidUploadId($uploadId)) {
            return null;
        }

        $path = $this->sessionDir($uploadId).'/'.self::META_FILE;
        if (! is_file($path)) {
            return null;
        }

        $meta = json_decode((string) File::get($path), true);

        return is_array($meta) ? $meta : null;
    }

    /**
     * 会话目录绝对路径。调用前必须已通过 isValidUploadId 校验，防止目录穿越。
     */
    protected function sessionDir(string $uploadId): string
    {
        return storage_path(self::CHUNK_ROOT.'/'.$uploadId);
    }

    /**
     * 回收僵尸会话：meta.json 的 mtime 空闲超过 SESSION_TTL，或无 meta.json 的孤儿目录
     * 空闲超过 ORPHAN_GRACE_SECONDS 者一律删除
     *
     * 在每次 init 时顺带执行，无需额外定时任务。
     * 时间源统一用 now()->timestamp 而非 PHP 原生 time()：两者在正常运行时完全等价，
     * 但前者受 Carbon 测试时钟驱动（travelTo / setTestNow），TTL 时效行为才可被测试覆盖。
     */
    protected function cleanupStale(): void
    {
        $root = storage_path(self::CHUNK_ROOT);
        if (! is_dir($root)) {
            return;
        }

        $now = now()->timestamp;
        foreach (File::directories($root) as $dir) {
            if ($this->isStaleSession($dir, $now)) {
                File::deleteDirectory($dir);
            }
        }
    }

    /**
     * 判断单个会话目录是否已过期（判据是「距今多久没有活动」，不是「创建了多久」）
     *
     * 一律读文件 mtime，不读 meta.json 里的 ts 字段：ts 是创建时间，长耗时上传
     * （持续超过 SESSION_TTL）会被误判为僵尸，把正在传的分片全删掉。saveChunk 每次
     * 落盘都 touch meta.json，活跃会话的 mtime 自然保持新鲜，僵尸只可能是真没人管的。
     *
     * @param int $now 当前时间戳，由调用方传入以便测试精确控制时间源
     */
    protected function isStaleSession(string $dir, int $now): bool
    {
        $metaPath = $dir.'/'.self::META_FILE;

        // 无 meta.json 的孤儿目录：给 ORPHAN_GRACE_SECONDS 宽限，避开 createSession
        // 「目录已建、meta 尚未写盘」的窗口被并发 init 误删
        if (! is_file($metaPath)) {
            $dirMtime = $this->lastModified($dir);

            return $dirMtime === false || ($now - $dirMtime) > self::ORPHAN_GRACE_SECONDS;
        }

        $metaMtime = $this->lastModified($metaPath);

        return $metaMtime === false || ($now - $metaMtime) > self::SESSION_TTL;
    }

    /**
     * 读取路径的 mtime；路径不可读时返回 false
     *
     * 返回 false 表示目录/文件刚好被并发删除或权限不足——读不到年龄就只能判定可回收，
     * 否则这类死目录永远触达不了 TTL 判定，会永久驻留磁盘。故此处主动抑制 PHP warning
     * 并交由调用方按 false 分支处理（Laravel 会把 warning 升级为 ErrorException）。
     *
     * @return int|false Unix 时间戳；不可读返回 false
     */
    protected function lastModified(string $path): int|false
    {
        return @filemtime($path);
    }

    /**
     * 计算指定类型的分片字节数
     *
     * 取「PHP post_max_size / upload_max_filesize 较小值的一半（向下取整到 MB）」
     * 与「类型上限」的较小者，确保单片请求体远小于 PHP 限制，不会被丢弃。
     */
    public function calculateChunkSize(string $category): int
    {
        $capMb = self::CATEGORY_CHUNK_CAP_MB[$category] ?? self::DEFAULT_CHUNK_CAP_MB;

        return min($this->safeChunkMb(), $capMb) * self::BYTES_PER_MB;
    }

    /**
     * 由 PHP 自身限制推导安全分片 MB 数
     *
     * 留 50% 余量给 multipart boundary 与其他表单字段开销。
     * nginx client_max_body_size 无法从 PHP 读取，需运维确认 ≥ 8M（见实现说明）。
     */
    protected function safeChunkMb(): int
    {
        $limits = array_filter($this->phpLimitBytes(), fn ($value) => $value > 0);

        if ($limits === []) {
            return self::FALLBACK_CHUNK_MB;
        }

        // max(1, ...) 是下限保护：PHP 限制小于 2MB 时结果会被抬到 1MB，
        // 此时「留 50% 余量」的不变式不再成立（实际配置不会低到该档位）
        return max(1, (int) floor(min($limits) * self::SAFETY_RATIO / self::BYTES_PER_MB));
    }

    /**
     * 读取 PHP 请求体与上传体积上限（字节）
     *
     * 抽成独立方法是为测试提供注入点：post_max_size / upload_max_filesize
     * 属 PERDIR 指令，运行期 ini_set 无效，无法在测试中直接构造「无限制」场景。
     */
    protected function phpLimitBytes(): array
    {
        return [
            $this->parseIniSize((string) ini_get('post_max_size')),
            $this->parseIniSize((string) ini_get('upload_max_filesize')),
        ];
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

        $factors = ['k' => 1024, 'm' => self::BYTES_PER_MB, 'g' => self::BYTES_PER_MB * 1024];
        $factor = $factors[strtolower(substr($value, -1))] ?? 1;

        return $number * $factor;
    }
}
