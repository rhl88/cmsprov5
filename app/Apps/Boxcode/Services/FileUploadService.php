<?php

namespace App\Apps\Boxcode\Services;

use App\Services\AttachmentService;
use Illuminate\Http\UploadedFile;

class FileUploadService
{
    protected AttachmentService $attachmentService;

    public function __construct(AttachmentService $attachmentService)
    {
        $this->attachmentService = $attachmentService;
    }

    /**
     * 上传软件图标
     */
    public function uploadIcon(UploadedFile $file): array
    {
        $result = $this->attachmentService->upload($file, null);

        if ($result['code'] !== 0) {
            return ['code' => 41201, 'msg' => '图标上传失败：' . ($result['message'] ?? '未知错误')];
        }

        return [
            'code' => 0,
            'msg' => '上传成功',
            'data' => [
                'url' => $result['data']['url'] ?? '',
                'name' => $result['data']['name'] ?? '',
            ],
        ];
    }

    /**
     * 上传软件截图（支持多张）
     */
    public function uploadScreenshots(array $files): array
    {
        $results = [];
        $errors = [];

        foreach ($files as $file) {
            $result = $this->attachmentService->upload($file, null);
            if ($result['code'] === 0) {
                $results[] = $result['data']['url'] ?? '';
            } else {
                $errors[] = $file->getClientOriginalName() . ': ' . ($result['message'] ?? '上传失败');
            }
        }

        if (empty($results)) {
            return ['code' => 41202, 'msg' => '截图上传失败：' . implode('; ', $errors)];
        }

        return [
            'code' => 0,
            'msg' => count($errors) > 0 ? '部分截图上传失败' : '上传成功',
            'data' => ['urls' => $results, 'errors' => $errors],
        ];
    }

    /**
     * 上传版本文件
     */
    public function uploadVersionFile(UploadedFile $file): array
    {
        $result = $this->attachmentService->upload($file, null);

        if ($result['code'] !== 0) {
            return ['code' => 41203, 'msg' => '文件上传失败：' . ($result['message'] ?? '未知错误')];
        }

        return [
            'code' => 0,
            'msg' => '上传成功',
            'data' => [
                'url' => $result['data']['url'] ?? '',
                'name' => $result['data']['name'] ?? '',
                'size' => $result['data']['size'] ?? 0,
            ],
        ];
    }
}
