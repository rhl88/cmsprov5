<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Services\SocialAuthService;
use App\Apps\Unilogin\Services\SessionService;
use App\Apps\Unilogin\Models\UserSession;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController
{
    protected SocialAuthService $socialAuthService;

    protected SessionService $sessionService;

    public function __construct(SocialAuthService $socialAuthService, SessionService $sessionService)
    {
        $this->socialAuthService = $socialAuthService;
        $this->sessionService = $sessionService;
    }

    public function info()
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(ApiResponse::error(40001, '未登录'));
        }

        return response()->json(ApiResponse::success($user));
    }

    public function profile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'nickname' => 'nullable|string|max:50',
            'avatar' => 'nullable|string|max:255',
        ]);

        $user->fill($request->only(['nickname', 'avatar']));
        $user->save();

        return response()->json(ApiResponse::success($user, '更新成功'));
    }

    public function password(Request $request)
    {
        $request->validate([
            'old_password' => 'required|string',
            'password' => 'required|string|min:6|max:50|confirmed',
        ]);

        $user = auth()->user();

        if (!Hash::check($request->input('old_password'), $user->password)) {
            return response()->json(ApiResponse::error(40001, '原密码错误'));
        }

        $user->password = Hash::make($request->input('password'));
        $user->save();

        return response()->json(ApiResponse::success(null, '密码修改成功'));
    }

    public function sessions()
    {
        $userId = auth()->id();

        $sessions = UserSession::where('user_id', $userId)
            ->where('status', 1)
            ->orderBy('create_time', 'desc')
            ->get();

        return response()->json(ApiResponse::success($sessions));
    }

    public function deleteSession(int $id)
    {
        $session = UserSession::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$session) {
            return response()->json(ApiResponse::error(40001, '会话不存在'));
        }

        $this->sessionService->invalidate($session->session_id);

        return response()->json(ApiResponse::success(null, '会话已注销'));
    }

    public function bindSocial(Request $request, string $channel)
    {
        $userId = auth()->id();

        try {
            $url = $this->socialAuthService->getAuthorizeUrl($channel, 'bind');

            return response()->json(ApiResponse::success(['authorize_url' => $url]));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function unbindSocial(string $channel)
    {
        $userId = auth()->id();

        try {
            $this->socialAuthService->unbindSocialAccount($userId, $channel);

            return response()->json(ApiResponse::success(null, '解绑成功'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function socialBindings()
    {
        $userId = auth()->id();

        $bindings = \App\Models\UserThirdParty::where('user_id', $userId)->get();

        return response()->json(ApiResponse::success($bindings));
    }
}
