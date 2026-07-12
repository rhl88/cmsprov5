<?php

namespace App\Apps\CmsproUsercenter\Controllers\Master;

use App\Apps\CmsproUsercenter\Services\OAuthService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TokenController extends Controller
{
    protected OAuthService $oauth;

    public function __construct(OAuthService $oauth)
    {
        $this->oauth = $oauth;
    }

    /**
     * 连接测试端点
     */
    public function ping(Request $request)
    {
        $appId = $request->query('client_id');
        $appSecret = $request->query('client_secret');

        $client = $this->oauth->validateClient($appId, $appSecret);
        if (!$client) {
            return response()->json(['success' => false, 'message' => '凭证无效'], 401);
        }

        return response()->json([
            'success' => true,
            'role' => 'master',
            'app_name' => $client->app_name,
        ]);
    }

    /**
     * 令牌端点
     */
    public function token(Request $request)
    {
        $grantType = $request->input('grant_type');

        if ($grantType === 'authorization_code') {
            return $this->handleAuthorizationCode($request);
        }

        if ($grantType === 'refresh_token') {
            return $this->handleRefreshToken($request);
        }

        return response()->json(['error' => 'unsupported_grant_type'], 400);
    }

    protected function handleAuthorizationCode(Request $request)
    {
        $result = $this->oauth->exchangeAuthCode(
            $request->input('code'),
            $request->input('client_id'),
            $request->input('client_secret'),
            $request->input('redirect_uri')
        );

        if (isset($result['error'])) {
            return response()->json(['error' => $result['error'], 'message' => $result['message']], 400);
        }

        return response()->json($result);
    }

    protected function handleRefreshToken(Request $request)
    {
        $result = $this->oauth->refreshAccessToken(
            $request->input('refresh_token'),
            $request->input('client_id'),
            $request->input('client_secret')
        );

        if (isset($result['error'])) {
            return response()->json(['error' => $result['error'], 'message' => $result['message']], 400);
        }

        return response()->json($result);
    }
}
