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
     * 取 60 秒的依据：判据比较的是「目录 mtime」与 now()，二者可能来自不同时钟源——
     * 系统时钟被 NTP 校正或人工调整会出现跳变，SMB/NFS 网络盘的 mtime 粒度更粗且服务端
     * 与本机存在时钟偏差。刚建好的目录 mtime 可能滞后数秒，需一段宽限期吸收这类偏差，
     * 同时不至于让「建目录后进程崩溃」的真残骸长期占用磁盘；反之 mtime「落在未来」时
     * ($now - $dirMtime) 为负数、恒不大于阈值，直接落入保留分支，该方向并不依赖宽限期。
     *
     * 另注：Windows NTFS 出于性能考虑最多可能延迟约 15 秒刷新目录 mtime，但该惰性刷新
     * 作用于「目录内容变更后其自身 mtime 的更新」；本分支读的是 makeDirectory 刚创建目录
     * 的初始 mtime（创建时刻即写入，不受该延迟影响），故 15 秒不是此处的取值依据。
     */
    protected const ORPHAN_GRACE_SECONDS = 60;

    /**
     * 会话活跃时间的刷新节流窗口（秒）
     *
     * saveChunk 每次落盘都要刷新 meta.json 的 mtime（僵尸判定的唯一判据），但上千片的大文件
     * 逐片 stat + touch 纯属浪费 syscall，故距上次刷新不足该时长时跳过。
     * 取值须显著小于 SESSION_TTL（这里是 1 天的 1/1440），避免被误回收。
     */
    protected const ACTIVITY_REFRESH_SECONDS = 60;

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
     * HTTP 层（AttachmentController 的 chunkInit/chunkUpload/chunkComplete）已统一 strtolower 归一，
     * 大写标识亦可正常工作；本 Pattern 只接受小写，直接调用 Service 时必须传小写。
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
     * 接收并落盘单个分片
     *
     * 幂等：同一序号重复上传直接覆盖，不报错、不重复计数——这是断点续传与前端自动重试的
     * 基础（重试可能发生在上一次已成功但响应丢失时）。
     *
     * 所有校验一律以 meta.json 为权威（不按 size / chunk_size 重算，重算受运行期 ini 漂移
     * 影响），且全部通过后才 move()，越界与超限一律不落盘。
     * 本方法不调 cleanupStale：僵尸回收只在 init() 时顺带执行。
     *
     * @return array ApiResponse 结构；成功时 data 含 received（已落盘分片数）
     */
    public function saveChunk(string $uploadId, int $index, UploadedFile $chunk): array
    {
        $meta = $this->readMeta($uploadId);
        if ($meta === null) {
            // 禁止自动重建 meta：重建会拿到与已落盘分片不一致的 chunk_size，合并必然错位。
            // 让前端重走 init()，由 init 的 meta 校验决定复用还是作废旧目录
            return ApiResponse::error(40201, '上传会话已过期，请重新开始');
        }

        if (! $this->isChunkIndexInRange($index, $meta)) {
            return ApiResponse::error(40201, '分片序号超出范围');
        }

        if (! $this->isChunkSizeAllowed($index, $meta, $chunk->getSize())) {
            return ApiResponse::error(40201, '分片体积超出限制');
        }

        $dir = $this->sessionDir($uploadId);
        // 只允许「序号.part」这一种命名：scanUploaded() 用 (int) basename() 强转，
        // 任何旁支文件名都会被静默算成某个序号的分片
        $chunk->move($dir, $index.self::PART_EXTENSION);
        $this->refreshSessionActivity($dir.'/'.self::META_FILE);

        return ApiResponse::success(['received' => count($this->scanUploaded($uploadId))]);
    }

    /**
     * 合并全部分片并委托 AttachmentService 入库
     *
     * 所有校验与取值一律以 meta.json 为权威，请求参数只在 meta 缺少对应字段时兜底。
     *
     * @param  array  $options  可选键：group_id(int)、app_id(string)、trace(array)
     * @return array 与 /api/admin/attachments/upload 一致的单文件包装结构
     */
    public function complete(string $uploadId, string $name, array $options = []): array
    {
        $meta = $this->readMeta($uploadId);
        if ($meta === null) {
            return ApiResponse::error(40201, '上传会话已过期，请重新开始');
        }

        $totalChunks = (int) ($meta['total_chunks'] ?? 0);
        $missing = $this->missingChunks($uploadId, $totalChunks);
        if ($missing !== []) {
            // 保留会话目录，前端可凭同一 identifier 续传缺失片
            return ApiResponse::error(40201, '分片缺失，请续传后重试', ['missing' => $missing]);
        }

        try {
            // 逐片校验大小：接收阶段对末片宽松（允许重传任意大小），合并阶段必须严格，
            // 否则「中间片少 N 字节、末片多 N 字节」的错位文件能通过总大小校验而静默入库
            if (! $this->chunksMatchMeta($uploadId, $meta)) {
                return ApiResponse::error(40201, '分片大小校验失败，请重新上传');
            }

            $mergedPath = $this->mergeChunks($uploadId, $totalChunks);

            if (filesize($mergedPath) !== (int) $meta['size']) {
                return ApiResponse::error(40201, '合并文件大小校验失败，请重新上传');
            }

            // name 以 meta 为权威：AttachmentService 用原始文件名决定扩展名与入库 name，
            // 若采信请求参数，攻击者可用同一 uploadId 把 video 内容按 .jpg 入库。
            // init 阶段已按 meta 里的 name 校验过扩展名，它是可信来源
            return $this->storeMergedFile($mergedPath, (string) ($meta['name'] ?? $name), $options);
        } catch (\Throwable $exception) {
            // 合并/入库异常一律转业务错误码，不冒泡成 500；finally 仍会清理临时目录
            report($exception);

            return ApiResponse::error(40201, '分片合并失败，请重新上传');
        } finally {
            // 无论成功失败都回收临时目录，防止磁盘堆积
            File::deleteDirectory($this->sessionDir($uploadId));
        }
    }

    /**
     * 列出尚未落盘的分片序号
     *
     * 逐序号 is_file 判断，不用 scanUploaded()：后者用 (int) basename() 强转，目录里若混入
     * abc.part 会被静默算成 0 号片，导致 0 号缺失漏报、随后合并时 fopen('0.part') 失败。
     */
    protected function missingChunks(string $uploadId, int $totalChunks): array
    {
        $dir = $this->sessionDir($uploadId);
        $missing = [];

        for ($index = 0; $index < $totalChunks; $index++) {
            if (! is_file($dir.'/'.$index.self::PART_EXTENSION)) {
                $missing[] = $index;
            }
        }

        return $missing;
    }

    /**
     * 逐片校验已落盘分片的大小是否与 meta 推导值完全一致
     *
     * 不能只看合并后的总字节数：「中间片少 N 字节、末片多 N 字节」的错位文件总大小恰好
     * 相等，能通过总大小校验，且因内容已变化 md5 无法命中已传文件的去重记录，静默入库坏文件。
     * 末片期望值是余数（size - chunk_size * (total_chunks - 1)），与 saveChunk 的末片豁免
     * 是分层关系：接收阶段宽松，合并阶段严格。
     */
    protected function chunksMatchMeta(string $uploadId, array $meta): bool
    {
        $dir = $this->sessionDir($uploadId);
        $chunkSize = (int) ($meta['chunk_size'] ?? 0);
        $totalChunks = (int) ($meta['total_chunks'] ?? 0);
        $lastChunkSize = (int) ($meta['size'] ?? 0) - $chunkSize * ($totalChunks - 1);

        for ($index = 0; $index < $totalChunks; $index++) {
            $expected = $index === $totalChunks - 1 ? $lastChunkSize : $chunkSize;
            if (filesize($dir.'/'.$index.self::PART_EXTENSION) !== $expected) {
                return false;
            }
        }

        return true;
    }

    /**
     * 按序号顺序流式合并分片，返回合并产物路径
     *
     * 用 stream_copy_to_stream 而非 file_get_contents 拼接：单文件可达数百 MB，
     * 整体读入内存会直接打爆 memory_limit。
     *
     * @throws \RuntimeException 目标文件或分片无法打开时
     */
    protected function mergeChunks(string $uploadId, int $totalChunks): string
    {
        $dir = $this->sessionDir($uploadId);
        $mergedPath = $dir.'/merged.bin';

        $target = fopen($mergedPath, 'wb');
        if ($target === false) {
            throw new \RuntimeException('无法创建合并目标文件');
        }

        try {
            for ($index = 0; $index < $totalChunks; $index++) {
                $source = fopen($dir.'/'.$index.self::PART_EXTENSION, 'rb');
                if ($source === false) {
                    throw new \RuntimeException("分片 {$index} 读取失败");
                }

                stream_copy_to_stream($source, $target);
                fclose($source);
            }
        } finally {
            fclose($target);
        }

        return $mergedPath;
    }

    /**
     * 以合并产物构造 UploadedFile 并委托 AttachmentService::upload() 入库
     *
     * testMode=true：产物已是落在会话目录内的真实文件，没有 HTTP 上传上下文，
     * 需让后续 move()/storeAs() 走普通文件读写而非 move_uploaded_file。
     */
    protected function storeMergedFile(string $mergedPath, string $name, array $options): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($mergedPath) ?: 'application/octet-stream';
        $file = new UploadedFile($mergedPath, $name, $mime, null, true);

        $result = $this->attachmentService->upload(
            $file,
            isset($options['group_id']) ? (int) $options['group_id'] : null,
            isset($options['app_id']) && $options['app_id'] !== '' ? (string) $options['app_id'] : null,
            $options['trace'] ?? []
        );

        if ((int) $result['code'] !== 0) {
            return $this->wrapSingleResult([], [['name' => $name, 'message' => $result['message']]]);
        }

        return $this->wrapSingleResult([$result['data']], []);
    }

    /**
     * 包装成与 /api/admin/attachments/upload 一致的单文件结果结构，前端可复用同一套处理
     *
     * failed 项键名与 AttachmentController::upload() 保持一致（name + message），
     * 前端可直接复用 failed[i].message 读取失败原因，勿改回其他键名。
     */
    protected function wrapSingleResult(array $success, array $failed): array
    {
        return [
            'code' => $failed === [] ? 0 : 40201,
            'message' => $failed === [] ? 'success' : ($failed[0]['message'] ?? '上传失败'),
            'data' => [
                'success' => $success,
                'failed' => $failed,
                'success_count' => count($success),
                'failed_count' => count($failed),
            ],
            'timestamp' => time(),
        ];
    }

    /**
     * 校验分片序号是否落在 meta 记录的总片数内
     *
     * 序号是 saveChunk 新引入的攻击面：init 靠 UPLOAD_ID_PATTERN 挡目录穿越，序号没有
     * 任何格式约束，且直接参与落盘文件名。故形参已声明为 int（非整型请求值在进入本方法
     * 前即被拒绝），再以 meta 的 total_chunks 为权威判定，任何 meta 缺字段/为 0 的情况
     * 一律判越界（保守拒绝）。
     */
    protected function isChunkIndexInRange(int $index, array $meta): bool
    {
        $totalChunks = (int) ($meta['total_chunks'] ?? 0);

        return $index >= 0 && $index < $totalChunks;
    }

    /**
     * 校验分片体积不超过 meta 记录的 chunk_size
     *
     * 末片豁免：末片承载余数字节，天然小于 chunk_size（前端按 chunk_size 切片，最后一片
     * 只切到文件尾）。若末片也按 chunk_size 强制要求，最后一传永远失败，用户卡在 99%。
     */
    protected function isChunkSizeAllowed(int $index, array $meta, int $size): bool
    {
        if ($index === (int) ($meta['total_chunks'] ?? 0) - 1) {
            return true;
        }

        return $size <= (int) ($meta['chunk_size'] ?? 0);
    }

    /**
     * 刷新会话活跃时间：touch meta.json 并保持其 mtime 新鲜
     *
     * 僵尸判定 isStaleSession() 只读 meta.json 的文件 mtime；写 N.part 只刷新**目录**的
     * mtime，而目录 mtime 仅在「孤儿目录」分支被读。因此不 touch 的话，一次持续超过
     * SESSION_TTL 的活跃上传，仍会在别的用户 init() 顺带回收时被整体删除。
     *
     * 节流：距上次刷新不足 ACTIVITY_REFRESH_SECONDS 时跳过，避免上千分片每片一次 syscall。
     * 节流判断用 now()->timestamp（与 cleanupStale 一致）以便被测试时钟覆盖；touch() 写入的
     * mtime 始终是系统时钟，两者在 travelTo 下并不一致，勿据此断言 mtime 等于测试时间。
     */
    protected function refreshSessionActivity(string $metaPath): void
    {
        $mtime = $this->lastModified($metaPath);

        // 读不到 mtime 说明 meta.json 已被并发删除（或 stat 瞬时失败）：本轮跳过、下次分片
        // 再试。绝不能对不存在的路径 touch——那会创建 0 字节的 meta.json，把会话变成
        // 永远无法解析、却因 mtime 新鲜而永不回收的残骸
        if ($mtime === false || now()->timestamp - $mtime <= self::ACTIVITY_REFRESH_SECONDS) {
            return;
        }

        // touch 失败（ACL 拒绝等）不影响本次分片已成功落盘，下次分片会再试，故抑制告警
        @touch($metaPath);

        // 同进程内后续 filemtime 会命中 stat 缓存里的旧值，必须清缓存
        clearstatcache(true, $metaPath);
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
     * 僵尸判定一律以 meta.json 的**文件 mtime** 为准，切勿把 ts 改回判据：一次上传若持续
     * 超过 SESSION_TTL，期间任何用户的 init 都会顺带把这个正在传输的会话当僵尸删掉。
     *
     * 契约：saveChunk 每次分片落盘后由 refreshSessionActivity() 按节流 touch meta.json
     * 刷新其 mtime（已实现），活跃会话才不会随时间推移被判为僵尸。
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
     * （持续超过 SESSION_TTL）会被误判为僵尸，把正在传的分片全删掉。「活跃会话的
     * mtime 保持新鲜」由 saveChunk → refreshSessionActivity() 负责 touch（已实现）。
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

            // `!== false` 是生产路径上的真实逻辑，不是等价冗余：去掉它 false 会在算术中
            // 降级为 0，($now - 0) 恒大于阈值，行为立刻翻转成「回收」
            return $dirMtime !== false && ($now - $dirMtime) > self::ORPHAN_GRACE_SECONDS;
        }

        $metaMtime = $this->lastModified($metaPath);

        return $metaMtime !== false && ($now - $metaMtime) > self::SESSION_TTL;
    }

    /**
     * 读取路径的 mtime；路径不可读时返回 false
     *
     * 返回 false 时调用方一律「保守保留」本轮不回收。filemtime 失败的三种成因中，
     * 「已被并发删除」下 deleteDirectory 对不存在路径是 no-op、「ACL 拒绝 stat」下
     * deleteDirectory 通常同样被拒，两个处置方向完全等价；唯一有实质差别的是网络盘 /
     * SMB / 杀软导致的**瞬时** stat 失败（路径确实存在）——此时判回收会删光一个活跃
     * 会话的全部分片（用户数 GB 上传归零），而保守保留只是本轮跳过，下一次 init 即可
     * 正常按 TTL 判定回收，不会造成泄漏。故此处主动抑制 PHP warning 并返回 false
     * （Laravel 会把 warning 升级为 ErrorException），由调用方走保守分支。
     *
     * 可覆写性（seam）仅用于测试注入 filemtime 失败（返回 false）：mtime 本身可由测试
     * 用 touch() 自然构造（测试基座的 touchPath() 就是这么做的），与 phpLimitBytes()
     * 同属「真实值可自然构造、异常值才需 seam」的注入点。
     *
     * ⚠️ 部署形态依赖：当前走 php-fpm（.env 无 OCTANE_SERVER、config/octane.php 未发布），
     * PHP 的 stat 缓存随请求结束清理，无问题；但 composer.json 已含 laravel/octane ^2.17（当前锁定 v2.17.5），
     * 若日后改用 Octane 常驻 worker，stat 缓存会跨请求保留，filemtime() 可能读到陈旧值
     * 把活跃会话误判为僵尸，届时必须先在此处 clearstatcache(true, $path)。Octane 当前
     * 未启用，故不加该调用（避免为不可能发生的场景做防御）。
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
