<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Services\TwoFactorService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class TwoFactorController
{
    protected TwoFactorService $twoFactorService;

    public function __construct(TwoFactorService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    public function verify(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer',
            'code' => 'required|string|size:6',
        ]);

        try {
            $valid = $this->twoFactorService->verify(
                $request->input('user_id'),
                $request->input('code')
            );

            if (!$valid) {
                return response()->json(ApiResponse::error(40001, '验证码错误'));
            }

            return response()->json(ApiResponse::success(null, '验证成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function setup(Request $request)
    {
        $userId = auth()->id();

        try {
            $result = $this->twoFactorService->setup($userId);

            return response()->json(ApiResponse::success($result, '2FA设置已初始化'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
