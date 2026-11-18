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

        if ($config['hash_check']) {
            $hash = md5_file($file->getRealPath());
            $existing = Attachment::where('hash', $hash)->first();
            if ($existing) {
                return ApiResponse::success($existing, '文件已存在，直接返回');
            }
        } else {
            $hash = md5_file($file->getRealPath());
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
     * 替换附件文件：保持附件 ID 与 URL 不变，覆盖写入原物理文件。
     *
     * 仅允许同类型替换（图片→图片、文件→文件、视频→视频），避免原 URL 后缀
     * 与实际内容类型不一致，导致浏览器按错误的 Content-Type 打开文件。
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
        $stream = fopen($file->getRealPath(), 'r');

        try {
            Storage::disk($disk)->put($attachment->path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $attachment->update([
            'name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'size' => $file->getSize(),
            'hash' => md5_file($file->getRealPath()),
            'status' => 1,
        ]);

        // 附件上传后钩子：替换等同一次覆盖上传，复用现有后置处理
        $this->hookManager()->doAction('attachment.after_upload', $attachment);

        return ApiResponse::success($attachment->load(['user:id,username,name', 'attachmentGroup:id,name']), '替换成功');
    }

    public function show(int $id): array
    {
        $attachment = Attachment::with(['user:id,username,name', 'attachmentGroup:id,name'])->find($id);

        if (! $attachment) {
            return ApiResponse::error(40302, '附件不存在');
        }

        return ApiResponse::success($attachment);
    }

    public function destroy(array $ids): array
    {
        $attachments = Attachment::whereIn('id', $ids)->get();

        if ($attachments->isEmpty()) {
            return ApiResponse::error(40302, '未找到指定附件');
        }

        DB::transaction(function () use ($attachments) {
            foreach ($attachments as $attachment) {
                // 附件删除前钩子：允许应用做关联校验或备份
                $this->hookManager()->doAction('attachment.before_delete', $attachment);
                if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                    Storage::disk($attachment->disk)->delete($attachment->path);
                }
                $attachment->delete();
            }
        });

        // 附件删除后钩子：事务提交后触发，用于级联清理
        foreach ($attachments as $attachment) {
            $this->hookManager()->doAction('attachment.after_delete', $attachment);
        }

        return ApiResponse::success(null, '删除成功');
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
