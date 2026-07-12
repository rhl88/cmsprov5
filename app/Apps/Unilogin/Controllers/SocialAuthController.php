<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Services\SocialAuthService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class SocialAuthController
{
    protected SocialAuthService $socialAuthService;

    public function __construct(SocialAuthService $socialAuthService)
    {
        $this->socialAuthService = $socialAuthService;
    }

    public function authorize(Request $request, string $channel)
    {
        try {
            $mode = $request->input('mode', 'login');
            $url = $this->socialAuthService->getAuthorizeUrl($channel, $mode);

            return redirect($url);
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function callback(Request $request, string $channel)
    {
        $code = $request->input('code');
        $state = $request->input('state');

        if (!$code || !$state) {
            return response()->json(ApiResponse::error(40001, '授权回调参数缺失'));
        }

        try {
            $result = $this->socialAuthService->handleCallback($channel, $code, $state);

            if ($result['mode'] === 'bind') {
                return response()->json(ApiResponse::success(null, '绑定成功'));
            }

            return response()->json(ApiResponse::success([
                'user' => $result['user'],
                'session_id' => $result['session_id'],
                'is_new' => $result['is_new'] ?? false,
            ], '登录成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
