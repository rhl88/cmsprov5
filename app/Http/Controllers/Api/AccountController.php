<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    /**
     * 保存本人资料（个人中心专属接口，仅作用于登录者本人）
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $result = $this->authService->updateProfile(
            $request->user('admin'),
            $request->validated()
        );

        return response()->json($result);
    }

    /**
     * 上传本人头像
     *
     * 统一走 AttachmentService 上传（记录上传者/IP/渠道/UA、按配置校验扩展名与大小），
     * 上传成功后更新本人 avatar 字段，遵循系统上传规范。
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|image',
        ], [
            'file.required' => '请选择头像图片',
            'file.file' => '上传内容无效',
            'file.image' => '头像必须为图片文件',
        ]);

        $result = $this->authService->updateAvatar(
            $request->user('admin'),
            $request->file('file'),
            [
                'channel' => 'admin',
                'ip' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
            ]
        );

        return response()->json($result);
    }
}