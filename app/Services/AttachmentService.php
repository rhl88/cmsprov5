<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\AdminUser;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    protected ?array $uploadConfig = null;

    protected function getUploadConfig(): array
    {
        if ($this->uploadConfig !== null) {
            return $this->uploadConfig;
        }

        $codes = [
            'upload_image_max_size',
            'upload_file_max_size',
            'upload_video_max_size',
            'upload_image_extensions',
            'upload_file_extensions',
            'upload_video_extensions',
            'upload_hash_check',
        ];

        $dbValues = DB::table('config_items')
            ->whereIn('code', $codes)
            ->where('status', 1)
            ->pluck('value', 'code')
            ->toArray();

        $fallback = config('cmspro.upload', []);

        $this->uploadConfig = [
            'image_max_size' => isset($dbValues['upload_image_max_size'])
                ? (int) $dbValues['upload_image_max_size']
                : ($fallback['image_max_size'] ?? 5120),
            'file_max_size' => isset($dbValues['upload_file_max_size'])
                ? (int) $dbValues['upload_file_max_size']
                : ($fallback['file_max_size'] ?? 20480),
            'video_max_size' => isset($dbValues['upload_video_max_size'])
                ? (int) $dbValues['upload_video_max_size']
                : ($fallback['video_max_size'] ?? 102400),
            'image_extensions' => isset($dbValues['upload_image_extensions'])
                ? array_filter(array_map('trim', explode(',', $dbValues['upload_image_extensions'])))
                : ($fallback['allowed_extensions']['image'] ?? ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp']),
            'file_extensions' => isset($dbValues['upload_file_extensions'])
                ? array_filter(array_map('trim', explode(',', $dbValues['upload_file_extensions'])))
                : ($fallback['allowed_extensions']['file'] ?? ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar']),
            'video_extensions' => isset($dbValues['upload_video_extensions'])
                ? array_filter(array_map('trim', explode(',', $dbValues['upload_video_extensions'])))
                : ($fallback['allowed_extensions']['video'] ?? ['mp4', 'mp3']),
            'hash_check' => isset($dbValues['upload_hash_check'])
                ? ($dbValues['upload_hash_check'] === '1' || $dbValues['upload_hash_check'] === 'true')
                : true,
        ];

        return $this->uploadConfig;
    }

    public function getUploadConfigForFrontend(): array
    {
        $config = $this->getUploadConfig();

        return [
            'image_max_size' => $config['image_max_size'],
            'file_max_size' => $config['file_max_size'],
            'video_max_size' => $config['video_max_size'],
            'image_extensions' => $config['image_extensions'],
            'file_extensions' => $config['file_extensions'],
            'video_extensions' => $config['video_extensions'],
            'hash_check' => $config['hash_check'],
            'image_max_size_mb' => round($config['image_max_size'] / 1024, 1),
            'file_max_size_mb' => round($config['file_max_size'] / 1024, 1),
            'video_max_size_mb' => round($config['video_max_size'] / 1024, 1),
        ];
    }

    public function index(array $params)
    {
        $query = Attachment::with(['user:id,username,name', 'frontUser:id,username,nickname', 'attachmentGroup:id,name']);

        if (! empty($params['keyword'])) {
            $keyword = $params['keyword'];
            // 同时匹配原始文件名（name）与存储路径（path，含上传后重命名的存储文件名），
            // 用闭包包裹保证 OR 不破坏与其他筛选条件的 AND 组合
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('path', 'like', "%{$keyword}%");
            });
        }

        if (! empty($params['category'])) {
            $query->where('category', $params['category']);
        }

        if (! empty($params['app_id'])) {
            $query->where('app_id', $params['app_id']);
        }

        if (! empty($params['user_id'])) {
            $userId = trim((string) $params['user_id']);
            if (ctype_digit($userId)) {
                // 纯数字：按用户 ID 精确匹配
                $query->where('user_id', $userId);
            } else {
                // 用户名/昵称：后台(admin_users)与前台(users)一并模糊匹配
                $name = $userId;
                $adminIds = AdminUser::query()
                    ->where('username', 'like', "%{$name}%")
                    ->orWhere('name', 'like', "%{$name}%")
                    ->pluck('id');
                $frontIds = User::query()
                    ->where('username', 'like', "%{$name}%")
                    ->orWhere('nickname', 'like', "%{$name}%")
                    ->pluck('id');
                $ids = $adminIds->merge($frontIds)->unique()->values();
                $query->whereIn('user_id', $ids);
            }
        }

        if (isset($params['group_id']) && $params['group_id'] !== '') {
            if ($params['group_id'] === '0' || $params['group_id'] === 0) {
                $query->whereNull('group_id');
            } else {
                $query->where('group_id', $params['group_id']);
            }
        }

        if (! empty($params['start_date'])) {
            $query->where('create_time', '>=', $params['start_date'].' 00:00:00');
        }

        if (! empty($params['end_date'])) {
            $query->where('create_time', '<=', $params['end_date'].' 23:59:59');
        }

        $perPage = $params['per_page'] ?? config('cmspro.pagination.per_page', 15);
        $paginator = $query->orderBy('id', 'desc')->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 判定同内容文件（md5 相同）在上传时该如何处置
     *
     * 去重只应省掉「重复存储」，不能吃掉「上传行为本身」。因此按上传者归属区分三态：
     * - none：库中无同内容记录，正常落盘入库；
     * - reuse：**同一归属方**已有同内容记录，直接复用该记录（同一个人重复传同一文件不该堆重复行）；
     * - share：同内容文件由**其他归属方**上传过，本次必须新增一条自己的记录，
     *          但物理文件共用（path 指向源记录），由引用计数决定何时真正删除文件。
     *
     * 归属方 = uploader_type + user_id。系统级上传（未登录/公共入口）user_id 为空，
     * 此时按 app_id + channel 区分归属，否则两个应用上传同一文件会互相覆盖 app_id，
     * 破坏按应用维度的附件隔离。
     *
     * @return array{action:string, source:Attachment|null}
     */
    protected function resolveHashDuplicate(
        string $hash,
        string $uploaderType,
        ?int $userId,
        ?string $appId = null,
        ?string $channel = null
    ): array {
        $candidates = Attachment::where('hash', $hash)
            // 头像记录不参与普通上传的去重：头像路径固定为 system/avatars/{类型}_{ID}.{扩展名}
            // 且每次覆盖写入，若被普通上传复用，附件列表会冒出一条 category=avatar 的记录，
            // 更糟的是它下次换头像时会被连带清理，刚上传的文件随即消失
            ->where(function ($query) {
                $query->whereNull('category')->orWhere('category', '!=', 'avatar');
            })
            ->orderBy('id')
            ->get();

        if ($candidates->isEmpty()) {
            return ['action' => 'none', 'source' => null];
        }

        $own = $candidates->first(function (Attachment $item) use ($uploaderType, $userId, $appId, $channel) {
            if ($item->uploader_type !== $uploaderType) {
                return false;
            }

            if ($uploaderType !== 'system') {
                return (int) $item->user_id === (int) $userId;
            }

            // 系统级上传没有账号，改用「应用 + 渠道」识别同一来源
            return (string) $item->app_id === (string) $appId
                && (string) $item->channel === (string) $channel;
        });

        if ($own) {
            // 自己的记录文件已丢失：复用会返回一个打不开的死链，改为正常落盘重建
            return $this->physicalFileExists($own)
                ? ['action' => 'reuse', 'source' => $own]
                : ['action' => 'none', 'source' => null];
        }

        // 源记录优先取「物理文件仍在」的那条，避免复用一条文件已消失的孤儿记录
        $source = $candidates->first(fn (Attachment $item) => $this->physicalFileExists($item));

        // 同内容的记录全部指向已丢失的文件：共享无意义（新记录同样打不开），
        // 退回正常落盘入库，让本次上传产生一份真实可用的文件
        if (! $source) {
            return ['action' => 'none', 'source' => null];
        }

        return ['action' => 'share', 'source' => $source];
    }

    /**
     * 为「同内容但不同上传者」的场景新增一条记录，物理文件沿用源记录
     *
     * 不重新落盘：文件字节完全一致，复制一份既浪费存储也无法回收（多副本各自为政）。
     * 新记录的 path / url / disk / hash / size 复制自源记录，与源记录构成同一物理文件的多个引用。
     *
     * extension / category 取本次上传的校验结果而非源记录：同内容文件的原始文件名可能不同
     * （例如同一张图分别叫 photo.png 与 photo.jpg），记录字段必须与自己的 name 自洽，
     * 否则会出现「名为 .jpg 而扩展名写 png」的分裂状态。访问地址仍保持源路径的扩展名，
     * 因此浏览器拿到的 Content-Type 与实际字节一致。
     *
     * @param  array  $overrides  本次上传者、业务归属与文件类型字段
     */
    protected function sharePhysicalFile(Attachment $source, array $overrides): Attachment
    {
        $attachment = Attachment::create([
            'user_id' => $overrides['user_id'],
            'uploader_type' => $overrides['uploader_type'],
            'ip' => $overrides['ip'],
            'channel' => $overrides['channel'],
            'user_agent' => $overrides['user_agent'],
            'name' => $overrides['name'],
            'path' => $source->path,
            'url' => $source->url,
            'mime_type' => $source->mime_type,
            'extension' => $overrides['extension'],
            'size' => $source->size,
            'hash' => $source->hash,
            'disk' => $source->disk,
            'category' => $overrides['category'],
            'group_id' => $overrides['group_id'],
            'app_id' => $overrides['app_id'],
            'status' => 1,
        ]);

        $this->hookManager()->doAction('attachment.after_upload', $attachment);

        return $attachment;
    }

    /**
     * 统计与给定附件共享同一物理文件的其他记录数（不含自身）
     *
     * 判据是 disk + path 完全相同——同内容文件无论由谁上传，物理文件只有一份，
     * 删除时必须等最后一个引用消失才可删文件。
     */
    public function countOtherFileReferences(Attachment $attachment): int
    {
        if ((string) $attachment->path === '') {
            return 0;
        }

        return $this->samePhysicalFileQuery($attachment->disk, (string) $attachment->path)
            ->where('id', '!=', $attachment->id)
            ->count();
    }

    /**
     * 按「物理文件身份」查询记录：disk 归一化 + path 精确匹配
     *
     * disk 必须归一化后再查，否则会漏掉引用、进而误删文件。三处口径必须一致：
     * - `fileReferenceKey()` 用 `$disk ?: 'public_uploads'` 归一化后作为分组键；
     * - 真正删文件时也用 `$disk ?: 'public_uploads'` 决定落在哪个盘；
     * - 而计数若直接用原始 disk 值，`where('disk', null)` 在 SQL 里恒为假
     *   （NULL 比较结果是 UNKNOWN），历史记录 disk 为空时会与 disk='public_uploads'
     *   的同类记录互相「看不见」——双方都以为自己是最后一个引用者，先删的一方
     *   就把文件删了，另一方随即变成指向空文件的死链。
     *
     * 故「未设置 disk」统一折算为 public_uploads（与框架 `upload()` 写入值一致），
     * 查询时把 NULL 与空串一并纳入同一组。
     *
     * @return \Illuminate\Database\Eloquent\Builder<Attachment>
     */
    protected function samePhysicalFileQuery(?string $disk, string $path)
    {
        $normalized = $disk ?: 'public_uploads';

        $query = Attachment::where('path', $path);

        if ($normalized === 'public_uploads') {
            return $query->where(function ($sub) {
                $sub->whereNull('disk')
                    ->orWhere('disk', '')
                    ->orWhere('disk', 'public_uploads');
            });
        }

        return $query->where('disk', $normalized);
    }

    /**
     * 判断附件记录指向的物理文件是否真实存在
     *
     * 云存储盘符下 exists 可能触发远端请求，异常时按「存在」处理，
     * 避免因一次远端抖动把可用记录判成孤儿而放弃复用。
     */
    protected function physicalFileExists(Attachment $attachment): bool
    {
        try {
            $disk = $attachment->disk ?: 'public_uploads';

            return Storage::disk($disk)->exists((string) $attachment->path);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * 统一预加载附件展示所需的关联，避免各返回点重复书写
     */
    protected function loadAttachmentRelations(Attachment $attachment): Attachment
    {
        return $attachment->load(['user:id,username,name', 'frontUser:id,username,nickname', 'attachmentGroup:id,name']);
    }

    /**
     * 上传附件，并记录完整上传回溯信息（谁/IP/渠道/应用/UA）。
     *
     * @param array $trace 上传上下文：ip、channel、user_agent
     */
    public function upload(UploadedFile $file, ?int $groupId = null, ?string $appId = null, array $trace = []): array
    {
        // 解析上传者：admin → developer → user → system
        $userId = null;
        $uploaderType = 'system';
        if (auth('admin')->check()) {
            $uploaderType = 'admin';
            $userId = auth('admin')->id();
        } elseif (auth('developer')->check()) {
            $uploaderType = 'developer';
            $userId = auth('developer')->id();
        } elseif (auth('web')->check()) {
            $uploaderType = 'user';
            $userId = auth('web')->id();
        }

        // 渠道：显式传入优先；未传时登录用户按其账号体系兜底，系统级必须显式提供
        $channel = (($trace['channel'] ?? '') !== '')
            ? $trace['channel']
            : ($uploaderType === 'system' ? null : $uploaderType);
        $ip = $trace['ip'] ?? null;
        $userAgent = $trace['user_agent'] ?? null;

        // 公共上传（未登录/系统级）必须附带应用归属与渠道，否则无法追溯，拒绝上传
        if ($uploaderType === 'system' && ($channel === null || $appId === null)) {
            return ApiResponse::error(40203, '公共上传必须携带 app_id 与 channel，以记录上传来源');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $category = $this->getCategoryByExtension($extension);

        $validationError = $this->validateFile($file, $extension, $category);
        if ($validationError) {
            return $validationError;
        }

        $config = $this->getUploadConfig();

        // 附件上传前钩子：允许应用改写上传文件或读取上传配置
        $file = $this->hookManager()->applyFilter('attachment.before_upload', $file, $config);

        $hash = md5_file($file->getRealPath());

        if ($config['hash_check']) {
            $duplicate = $this->resolveHashDuplicate($hash, $uploaderType, $userId, $appId, $channel);

            // 同一上传者已有同内容记录：直接复用，避免同一人在附件列表里堆出重复行
            if ($duplicate['action'] === 'reuse') {
                return ApiResponse::success(
                    $this->loadAttachmentRelations($duplicate['source']),
                    '文件已存在，直接返回'
                );
            }

            // 同内容文件已被其他上传者上传过：本次上传必须留下自己的记录，
            // 但物理文件相同，无需重复落盘，新记录沿用源记录的文件属性
            if ($duplicate['action'] === 'share') {
                $shared = $this->sharePhysicalFile($duplicate['source'], [
                    'user_id' => $userId,
                    'uploader_type' => $uploaderType,
                    'ip' => $ip,
                    'channel' => $channel,
                    'user_agent' => $userAgent,
                    'name' => $file->getClientOriginalName(),
                    'group_id' => $groupId,
                    'app_id' => $appId,
                    'extension' => $extension,
                    'category' => $category,
                ]);

                return ApiResponse::success(
                    $this->loadAttachmentRelations($shared),
                    '文件已存在，已新增本次上传记录'
                );
            }
        }

        $datePath = date('Y/m/d');
        $fileName = Str::random(40).'.'.$extension;
        // 附带应用ID时按应用隔离目录：public/uploads/{appId}/{Y/m/d}/；未附带时保持旧路径 public/uploads/{Y/m/d}/
        $storePath = $appId ? $appId.'/'.$datePath : $datePath;
        $path = $file->storeAs($storePath, $fileName, 'public_uploads');

        $attachment = Attachment::create([
            'user_id' => $userId,
            'uploader_type' => $uploaderType,
            'ip' => $ip,
            'channel' => $channel,
            'user_agent' => $userAgent,
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'url' => '/uploads/'.$path,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'size' => $file->getSize(),
            'hash' => $hash,
            'disk' => 'public_uploads',
            'category' => $category,
            'group_id' => $groupId,
            'app_id' => $appId,
            'status' => 1,
        ]);

        // 附件上传后钩子：用于记录日志、生成缩略图等扩展处理
        $this->hookManager()->doAction('attachment.after_upload', $attachment);

        return ApiResponse::success($attachment->load(['user:id,username,name', 'attachmentGroup:id,name']), '上传成功');
    }

    /**
     * 上传头像（固定文件名覆盖式）
     *
     * 头像属"一人一份"场景：路径固定为 public/uploads/system/avatars/{账号体系}_{用户ID}.{扩展名}，
     * 同名同扩展名直接覆盖写入，并先清理本人旧头像的文件与记录（含扩展名变更后的残留），
     * 仅保留最新一条，节约存储空间。仍写入 attachments 表以保留完整上传回溯（谁/IP/渠道/UA/时间）。
     *
     * 账号体系由调用方显式传入：三个守卫共用同一会话，若按守卫顺序探测，同浏览器同时登录后台与前台时
     * 前台用户会被误判为管理员，导致 user_{id} 被写成 admin_{id} 相互覆盖。
     *
     * @param  string  $uploaderType  账号体系：admin（后台管理员）、developer（开发者）、user（前台用户）
     * @param  array  $trace  上传上下文：ip、channel、user_agent
     */
    public function uploadAvatar(UploadedFile $file, string $uploaderType, array $trace = []): array
    {
        // 各账号体系对应的守卫，仅按传入类型取本人 ID，避免跨账号体系串号
        $guardMap = [
            'admin' => 'admin',
            'developer' => 'developer',
            'user' => 'web',
        ];

        $guard = $guardMap[$uploaderType] ?? null;
        if ($guard === null) {
            return ApiResponse::error(40203, '不支持的账号体系');
        }

        // 头像必须归属登录账号，未登录（system）无"本人"概念，不支持上传
        $userId = auth($guard)->id();
        if ($userId === null) {
            return ApiResponse::error(40203, '上传头像需要登录账号');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $category = $this->getCategoryByExtension($extension);

        // 头像仅允许图片
        if ($category !== 'image') {
            return ApiResponse::error(40201, '头像必须为图片文件');
        }

        $validationError = $this->validateFile($file, $extension, $category);
        if ($validationError) {
            return $validationError;
        }

        // 账号体系前缀避免后台管理员与前台用户 ID 相同而互相覆盖
        $fileName = $uploaderType.'_'.$userId.'.'.$extension;
        $relativePath = 'system/avatars/'.$fileName;

        $attributes = [
            'user_id' => $userId,
            'uploader_type' => $uploaderType,
            'ip' => $trace['ip'] ?? null,
            'channel' => (($trace['channel'] ?? '') !== '') ? $trace['channel'] : $uploaderType,
            'user_agent' => $trace['user_agent'] ?? null,
            'name' => $file->getClientOriginalName(),
            'path' => $relativePath,
            'url' => '/uploads/'.$relativePath,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'size' => $file->getSize(),
            'hash' => md5_file($file->getRealPath()),
            'disk' => 'public_uploads',
            'category' => 'avatar',
            'group_id' => null,
            'app_id' => null,
            'status' => 1,
        ];

        $attachment = DB::transaction(function () use ($file, $fileName, $attributes) {
            // 先清理旧头像，再覆盖写入，避免同名文件与旧记录错位
            $this->removeUserAvatarAttachments($attributes['uploader_type'], $attributes['user_id']);
            $file->storeAs('system/avatars', $fileName, 'public_uploads');

            return Attachment::create($attributes);
        });

        // 附件上传后钩子：用于记录日志、生成缩略图等扩展处理
        $this->hookManager()->doAction('attachment.after_upload', $attachment);

        return ApiResponse::success($attachment, '头像上传成功');
    }

    /**
     * 清理指定账号的旧头像附件（记录 + 磁盘文件），实现覆盖写入前的空间回收
     */
    protected function removeUserAvatarAttachments(string $uploaderType, int $userId): void
    {
        $oldAttachments = Attachment::where('uploader_type', $uploaderType)
            ->where('user_id', $userId)
            ->where('category', 'avatar')
            ->get();

        foreach ($oldAttachments as $old) {
            $this->hookManager()->doAction('attachment.before_delete', $old);
            if ($old->disk && Storage::disk($old->disk)->exists($old->path)) {
                Storage::disk($old->disk)->delete($old->path);
            }
            $old->delete();
        }
    }

    /**
     * 替换附件文件：默认保持附件 ID 与 URL 不变，覆盖写入原物理文件。
     *
     * 仅允许同类型替换（图片→图片、文件→文件、视频→视频），避免原 URL 后缀
     * 与实际内容类型不一致，导致浏览器按错误的 Content-Type 打开文件。
     *
     * 共享文件例外：若该物理文件还被**其他附件记录**引用（同内容多上传者共享同一份），
     * 就地覆盖会连带改掉别人的文件内容。此时改为写新文件并让本记录改指向新路径，
     * 其他引用者内容保持不变——替换语义是「换掉我这条记录的文件」，不是「换掉所有人共用的文件」。
     */
    public function replace(int $id, UploadedFile $file): array
    {
        $attachment = Attachment::find($id);

        if (! $attachment) {
            return ApiResponse::error(40302, '附件不存在');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $category = $this->getCategoryByExtension($extension);

        if ($category !== $attachment->category) {
            $oldLabel = $this->getCategoryLabel((string) $attachment->category);

            return ApiResponse::error(40201, "仅支持同类型替换：原附件为{$oldLabel}，所选文件为{$this->getCategoryLabel($category)}");
        }

        $validationError = $this->validateFile($file, $extension, $category);
        if ($validationError) {
            return $validationError;
        }

        // 附件上传前钩子：与上传流程共用，允许应用改写待替换的文件
        $file = $this->hookManager()->applyFilter('attachment.before_upload', $file, $this->getUploadConfig());

        $disk = $attachment->disk ?: 'public_uploads';

        // 共享物理文件时改走写新文件，避免污染其他记录的同一份文件
        $isShared = $this->countOtherFileReferences($attachment) > 0;
        $targetPath = $isShared ? $this->buildSiblingPath($attachment) : (string) $attachment->path;

        $this->writeStreamToDisk($disk, $targetPath, $file);

        $attributes = [
            'name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'size' => $file->getSize(),
            'hash' => md5_file($file->getRealPath()),
            'status' => 1,
        ];

        if ($isShared) {
            $attributes['path'] = $targetPath;
            $attributes['url'] = $this->buildUrlForPath($attachment, $targetPath);
        }

        $attachment->update($attributes);

        // 附件上传后钩子：替换等同一次覆盖上传，复用现有后置处理
        $this->hookManager()->doAction('attachment.after_upload', $attachment);

        return ApiResponse::success($this->loadAttachmentRelations($attachment), '替换成功');
    }

    /**
     * 为共享文件生成同目录下的新存储路径，保持上传时的目录规则不变
     */
    protected function buildSiblingPath(Attachment $attachment): string
    {
        $path = (string) $attachment->path;
        $directory = ltrim(str_contains($path, '/') ? dirname($path) : '', './');
        $extension = (string) ($attachment->extension ?: pathinfo($path, PATHINFO_EXTENSION));
        $fileName = Str::random(40).($extension !== '' ? '.'.$extension : '');

        return $directory !== '' && $directory !== '.' ? $directory.'/'.$fileName : $fileName;
    }

    /**
     * 按附件原有 url 形态推导新路径对应的访问地址
     *
     * 本地附件 url 形如 /uploads/{path}；云存储附件的 url 是绝对地址，
     * 此时保留原前缀只替换末尾，避免把云地址改成本地路径。
     */
    protected function buildUrlForPath(Attachment $attachment, string $path): string
    {
        $url = (string) $attachment->url;

        if ($url === '' || str_starts_with($url, '/uploads/')) {
            return '/uploads/'.$path;
        }

        $suffix = str_contains($url, '/') ? substr($url, strrpos($url, '/') + 1) : $url;

        return str_ends_with($url, $suffix) && $suffix !== ''
            ? substr($url, 0, -strlen($suffix)).basename($path)
            : $url;
    }

    /**
     * 以流方式写入磁盘，避免大文件整体读入内存
     */
    protected function writeStreamToDisk(string $disk, string $path, UploadedFile $file): void
    {
        $stream = fopen($file->getRealPath(), 'r');

        try {
            Storage::disk($disk)->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public function show(int $id): array
    {
        $attachment = Attachment::with(['user:id,username,name', 'attachmentGroup:id,name'])->find($id);

        if (! $attachment) {
            return ApiResponse::error(40302, '附件不存在');
        }

        return ApiResponse::success($attachment);
    }

    /**
     * 删除附件记录；物理文件仅在其最后一个引用被删除时才真正删除
     *
     * 同内容文件可能被多个上传者共享（见 resolveHashDuplicate 的 share 分支），
     * 此时多条记录指向同一个 disk + path。若每条记录删除时都删文件，先删的人会
     * 把后删的人的文件一起弄丢，导致后者的记录变成指向空文件的死链。
     * 因此按「当前剩余引用数」决策：还有别的记录引用该文件，就只删记录。
     *
     * 注意计数必须基于**本次批量删除之后**的剩余引用，故先一次性算出各物理文件
     * 被删除的条数，再判断删除后是否归零。
     */
    public function destroy(array $ids): array
    {
        $attachments = Attachment::whereIn('id', $ids)->get();

        if ($attachments->isEmpty()) {
            return ApiResponse::error(40302, '未找到指定附件');
        }

        // 物理文件键：disk|path → [库内总引用数, 本次删除数]
        $fileRefs = [];
        foreach ($attachments as $attachment) {
            $key = $this->fileReferenceKey($attachment);
            if ($key === null) {
                continue;
            }

            if (! isset($fileRefs[$key])) {
                $fileRefs[$key] = [
                    'disk' => $attachment->disk ?: 'public_uploads',
                    'path' => (string) $attachment->path,
                    // 用归一化查询统计总引用数：disk 为空的记录与 disk=public_uploads
                    // 的记录指向同一物理文件，漏算会导致误删（详见 samePhysicalFileQuery）
                    'total' => $this->samePhysicalFileQuery($attachment->disk, (string) $attachment->path)->count(),
                    'removing' => 0,
                ];
            }
            $fileRefs[$key]['removing']++;
        }

        DB::transaction(function () use ($attachments, $fileRefs) {
            $deletedKeys = [];

            foreach ($attachments as $attachment) {
                // 附件删除前钩子：允许应用做关联校验或备份
                $this->hookManager()->doAction('attachment.before_delete', $attachment);

                $attachment->delete();

                // 物理文件只在「本次删除后已无任何记录引用」时才删，且同一文件只尝试一次
                $key = $this->fileReferenceKey($attachment);
                if ($key !== null
                    && ! isset($deletedKeys[$key])
                    && $fileRefs[$key]['total'] - $fileRefs[$key]['removing'] <= 0) {
                    $deletedKeys[$key] = true;
                    $this->deletePhysicalFile($fileRefs[$key]['disk'], $fileRefs[$key]['path']);
                }
            }
        });

        // 附件删除后钩子：事务提交后触发，用于级联清理
        foreach ($attachments as $attachment) {
            $this->hookManager()->doAction('attachment.after_delete', $attachment);
        }

        $keptFiles = 0;
        foreach ($fileRefs as $ref) {
            if ($ref['total'] - $ref['removing'] > 0) {
                $keptFiles++;
            }
        }

        return ApiResponse::success(null, $keptFiles > 0
            ? "删除成功，{$keptFiles} 个文件仍被其他附件记录引用，已保留"
            : '删除成功');
    }

    /**
     * 物理文件引用键；路径为空（无效记录）时返回 null，不参与引用计数
     */
    protected function fileReferenceKey(Attachment $attachment): ?string
    {
        $path = (string) $attachment->path;

        return $path === '' ? null : ($attachment->disk ?: 'public_uploads').'|'.$path;
    }

    /**
     * 删除物理文件；文件已不存在时静默跳过
     *
     * 删除失败不应阻断记录删除——记录已经不可用，把异常抛出去只会让用户
     * 反复重试同一批数据；残留文件交由后续清理任务处理。
     */
    protected function deletePhysicalFile(string $disk, string $path): void
    {
        try {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function moveGroup(array $ids, ?int $groupId = null): array
    {
        $count = Attachment::whereIn('id', $ids)->update(['group_id' => $groupId]);

        return ApiResponse::success(null, "已移动 {$count} 个附件");
    }

    public function getStats(): array
    {
        $stats = [
            'image' => Attachment::where('category', 'image')->count(),
            'file' => Attachment::where('category', 'file')->count(),
            'video' => Attachment::where('category', 'video')->count(),
            'total' => Attachment::count(),
        ];

        return ApiResponse::success($stats);
    }

    public function getCategoryByExtension(string $extension): string
    {
        $config = $this->getUploadConfig();

        if (in_array($extension, $config['image_extensions'])) {
            return 'image';
        }

        if (in_array($extension, $config['video_extensions'])) {
            return 'video';
        }

        return 'file';
    }

    /**
     * 附件类型中文标签，用于替换等场景的提示文案
     */
    protected function getCategoryLabel(string $category): string
    {
        return match ($category) {
            'image' => '图片',
            'video' => '视频',
            'avatar' => '头像',
            default => '文件',
        };
    }

    protected function validateFile(UploadedFile $file, string $extension, string $category): ?array
    {
        $config = $this->getUploadConfig();

        $allAllowed = array_merge($config['image_extensions'], $config['file_extensions'], $config['video_extensions']);

        if (! in_array($extension, $allAllowed)) {
            return ApiResponse::error(40201, "不支持的文件类型：{$extension}");
        }

        $maxSizeKey = "{$category}_max_size";
        $maxSize = $config[$maxSizeKey] ?? 20480;

        if ($maxSize > 0 && $file->getSize() > $maxSize * 1024) {
            $maxMB = round($maxSize / 1024, 1);

            return ApiResponse::error(40201, "文件大小超过限制（最大 {$maxMB}MB）");
        }

        return null;
    }

    /**
     * 获取 HookManager 实例
     *
     * 通过容器获取而非构造函数注入，保持 Service 可被 `new` 直接实例化。
     * 未注册任何钩子回调时，applyFilter 原样返回值，doAction 空操作，绝对安全。
     */
    protected function hookManager(): HookManager
    {
        return app(HookManager::class);
    }
}
