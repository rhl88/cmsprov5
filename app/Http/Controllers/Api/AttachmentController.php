<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\AttachmentService;
use App\Services\ChunkUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttachmentController extends Controller
{
    protected AttachmentService $attachmentService;

    public function __construct(AttachmentService $attachmentService)
    {
        $this->attachmentService = $attachmentService;
    }

    public function uploadConfig(): JsonResponse
    {
        try {
            $config = $this->attachmentService->getUploadConfigForFrontend();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $config,
                'timestamp' => time(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '获取上传配置失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $result = $this->attachmentService->index($request->all());

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, '获取附件列表失败：'.$e->getMessage()));
        }
    }

    public function upload(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'files' => 'required|array',
                'files.*' => 'file',
                'group_id' => 'nullable|integer',
                'app_id' => 'nullable|string|max:64',
            ]);

            $groupId = $request->input('group_id');
            $appId = $request->input('app_id');
            $files = $request->file('files');
            $results = [];
            $errors = [];

            foreach ($files as $file) {
                $trace = [
                    'channel' => (string) $request->input('channel', ''),
                    'ip' => $request->ip(),
                    'user_agent' => (string) $request->userAgent(),
                ];
                $result = $this->attachmentService->upload($file, $groupId, $appId, $trace);
                if ($result['code'] !== 0) {
                    $errors[] = [
                        'name' => $file->getClientOriginalName(),
                        'message' => $result['message'],
                    ];
                } else {
                    $results[] = $result['data'];
                }
            }

            return response()->json([
                'code' => 0,
                'message' => empty($errors)
                    ? '全部上传成功'
                    : '部分文件上传失败',
                'data' => [
                    'success' => $results,
                    'failed' => $errors,
                    'success_count' => count($results),
                    'failed_count' => count($errors),
                ],
                'timestamp' => time(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '上传失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    /**
     * 初始化分片上传会话
     *
     * 同时承担通道判定与业务前置校验：服务端按 PHP 体积限制与文件类型算出
     * 权威 chunk_size，size <= chunk_size 时返回 use_chunk=false 让前端改走
     * 原单请求通道（且不创建任何临时目录）。扩展名白名单与类型限额在此提前
     * 校验，避免用户等几十分钟传完才发现文件不合法。
     *
     * 总片数不接受前端传入——chunk_size 由服务端计算，前端在 init 之前无从得知，
     * 若允许前端传 total_chunks 就会出现两个真相源。
     */
    public function chunkInit(Request $request, ChunkUploadService $chunkUploadService): JsonResponse
    {
        if ($denied = $this->ensureCanUpload($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'size' => 'required|integer|min:1',
            'identifier' => 'required|string|max:64',
        ], [], ['name' => '文件名', 'size' => '文件大小', 'identifier' => '文件标识']);

        try {
            $result = $chunkUploadService->init(
                $validated['name'],
                (int) $validated['size'],
                strtolower($validated['identifier'])
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '分片初始化失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    /**
     * 接收单个分片
     *
     * 每个请求只承载一个小分片，因此单请求耗时与体积都远低于 PHP 与 nginx 的限制，
     * 不会触发 post_max_size 丢弃请求体或 fastcgi_read_timeout 切断连接。
     * 同一序号重复上传由 Service 层幂等覆盖，支撑前端自动重试。
     */
    public function chunkUpload(Request $request, ChunkUploadService $chunkUploadService): JsonResponse
    {
        if ($denied = $this->ensureCanUpload($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'upload_id' => 'required|string|max:64',
            'chunk_index' => 'required|integer|min:0',
            'chunk' => 'required|file',
        ], [], ['upload_id' => '上传会话', 'chunk_index' => '分片序号', 'chunk' => '分片内容']);

        try {
            $result = $chunkUploadService->saveChunk(
                strtolower($validated['upload_id']),
                (int) $validated['chunk_index'],
                $request->file('chunk')
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '分片接收失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    /**
     * 合并分片并入库
     *
     * 响应结构与 upload() 保持一致（success / failed / success_count / failed_count），
     * 前端两条通道可共用同一套结果处理逻辑。$trace 构造方式与 upload() 完全相同，
     * 保证分片上传的附件在上传回溯（谁/IP/渠道/UA）上与单请求上传无差别。
     */
    public function chunkComplete(Request $request, ChunkUploadService $chunkUploadService): JsonResponse
    {
        if ($denied = $this->ensureCanUpload($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'upload_id' => 'required|string|max:64',
            'name' => 'required|string|max:255',
            'group_id' => 'nullable|integer',
            'app_id' => 'nullable|string|max:64',
        ], [], ['upload_id' => '上传会话', 'name' => '文件名']);

        try {
            $result = $chunkUploadService->complete(
                strtolower($validated['upload_id']),
                $validated['name'],
                [
                    'group_id' => $validated['group_id'] ?? null,
                    'app_id' => $validated['app_id'] ?? null,
                    'trace' => [
                        'channel' => (string) $request->input('channel', ''),
                        'ip' => $request->ip(),
                        'user_agent' => substr((string) $request->userAgent(), 0, 400),
                    ],
                ]
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '分片合并失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    /**
     * 分片三接口的权限闸门
     *
     * CheckPermission 中间件按 URI 推导权限码（admin.attachment.chunk.*），
     * 该码未登记在 admin_permissions 表中时会被直接放行。这里显式复用既有的
     * 「上传附件」权限，避免分片接口绕过单请求上传通道的权限控制。
     *
     * 注意：不能使用 abort(403)，框架兜底的 Throwable 渲染器会把未被前面
     * 回调匹配的 HttpException 统一转成 500，必须直接返回统一结构的响应。
     */
    private function ensureCanUpload(Request $request): ?JsonResponse
    {
        if ($request->user('admin')?->hasPermission('admin.attachment.upload')) {
            return null;
        }

        return response()->json([
            'code' => 40301,
            'message' => '无附件上传权限',
            'data' => null,
            'timestamp' => time(),
        ], 403);
    }

    public function show(int $id): JsonResponse
    {
        try {
            $result = $this->attachmentService->show($id);

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '获取附件详情失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    public function destroy(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'integer',
            ]);

            $result = $this->attachmentService->destroy($request->input('ids'));

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '删除失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    /**
     * 替换附件文件：保持附件 ID 与 URL 不变，覆盖原文件
     */
    public function replace(Request $request, int $id): JsonResponse
    {
        try {
            $request->validate([
                'file' => 'required|file',
            ]);

            $result = $this->attachmentService->replace($id, $request->file('file'));

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '替换失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }

    public function moveGroup(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'integer',
                'group_id' => 'nullable|integer',
            ]);

            $result = $this->attachmentService->moveGroup(
                $request->input('ids'),
                $request->input('group_id')
            );

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 50001,
                'message' => '移动分组失败：'.$e->getMessage(),
                'data' => null,
                'timestamp' => time(),
            ]);
        }
    }
}
