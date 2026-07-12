<?php

namespace App\Apps\CmsproUsercenter\Http\Middleware;

use App\Apps\CmsproUsercenter\Services\OAuthService;
use Closure;
use Illuminate\Http\Request;

class VerifyAccessToken
{
    protected OAuthService $oauth;

    public function __construct(OAuthService $oauth)
    {
        $this->oauth = $oauth;
    }

    public function handle(Request $request, Closure $next)
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error' => 'invalid_token', 'message' => '缺少Bearer Token'], 401);
        }

        $token = substr($authHeader, 7);
        $tokenData = $this->oauth->validateAccessToken($token);

        if (!$tokenData) {
            return response()->json(['error' => 'invalid_token', 'message' => '令牌无效或已过期'], 401);
        }

        $request->attributes->set('usercenter_token', $tokenData);

        return $next($request);
    }
}
