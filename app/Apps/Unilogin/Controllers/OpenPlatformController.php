<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Services\OpenPlatformService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class OpenPlatformController
{
    protected OpenPlatformService $openPlatformService;

    public function __construct(OpenPlatformService $openPlatformService)
    {
        $this->openPlatformService = $openPlatformService;
    }

    public function authorize(Request $request)
    {
        $request->validate([
            'app_code' => 'required|string',
            'redirect_uri' => 'required|string',
            'scope' => 'nullable|string',
            'nonce' => 'nullable|string',
        ]);

        $userId = auth()->id();

        if (!$userId) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }

        try {
            $code = $this->openPlatformService->authorize(
                $userId,
                $request->input('app_code'),
                $request->input('redirect_uri'),
                $request->input('scope'),
                $request->input('nonce')
            );

            return response()->json(ApiResponse::success([
                'code' => $code,
            ], '授权成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function token(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'app_code' => 'required|string',
            'app_secret' => 'required|string',
            'redirect_uri' => 'required|string',
        ]);

        try {
            $result = $this->openPlatformService->token(
                $request->input('code'),
                $request->input('app_code'),
                $request->input('app_secret'),
                $request->input('redirect_uri')
            );

            return response()->json(ApiResponse::success($result));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function userinfo(Request $request)
    {
        $accessToken = $request->bearerToken();

        if (!$accessToken) {
            $accessToken = $request->input('access_token');
        }

        if (!$accessToken) {
            return response()->json(ApiResponse::error(40001, '缺少访问令牌'));
        }

        try {
            $userinfo = $this->openPlatformService->userinfo($accessToken);

            return response()->json(ApiResponse::success($userinfo));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
