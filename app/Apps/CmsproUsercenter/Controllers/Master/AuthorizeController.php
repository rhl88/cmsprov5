<?php

namespace App\Apps\CmsproUsercenter\Controllers\Master;

use App\Apps\CmsproUsercenter\Models\MasterApp;
use App\Apps\CmsproUsercenter\Services\OAuthService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthorizeController extends Controller
{
    protected OAuthService $oauth;

    public function __construct(OAuthService $oauth)
    {
        $this->oauth = $oauth;
    }

    /**
     * 展示授权页面
     */
    public function authorize(Request $request)
    {
        $clientId = $request->query('client_id');
        $redirectUri = $request->query('redirect_uri');
        $scope = $request->query('scope', 'user');
        $state = $request->query('state');
        $responseType = $request->query('response_type');

        if ($responseType !== 'code') {
            return response()->json(['error' => 'unsupported_response_type'], 400);
        }

        // 验证从站应用
        $client = MasterApp::where('app_id', $clientId)->where('status', 1)->first();
        if (!$client) {
            return response()->view('cmspro.usercenter::Admin.error', [
                'message' => '无效的应用ID',
            ], 400);
        }

        // 验证回调地址
        if ($redirectUri !== $client->callback_url) {
            return response()->view('cmspro.usercenter::Admin.error', [
                'message' => '回调地址不匹配',
            ], 400);
        }

        // 检查是否自动批准
        $autoApprove = \App\Models\ConfigItem::where('code', 'app_cmspro_usercenter_auto_approve')->value('value');
        if ($autoApprove === '1') {
            return $this->doApprove($request, $client);
        }

        // 展示授权确认页面
        return view('cmspro.usercenter::Master.authorize', [
            'client' => $client,
            'scope' => $scope,
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ]);
    }

    /**
     * 用户确认授权
     */
    public function approve(Request $request)
    {
        $clientId = $request->input('client_id');
        $client = MasterApp::where('app_id', $clientId)->where('status', 1)->first();

        if (!$client) {
            return response()->json(['error' => 'invalid_client'], 400);
        }

        if ($request->input('action') === 'deny') {
            $redirectUri = $request->input('redirect_uri');
            $state = $request->input('state');
            $separator = str_contains($redirectUri, '?') ? '&' : '?';
            return redirect($redirectUri . $separator . 'error=access_denied&state=' . $state);
        }

        return $this->doApprove($request, $client);
    }

    /**
     * 执行授权
     */
    protected function doApprove(Request $request, MasterApp $client)
    {
        $user = auth()->user();
        $scope = $request->input('scope', $request->query('scope', 'user'));
        $redirectUri = $request->input('redirect_uri', $request->query('redirect_uri'));
        $state = $request->input('state', $request->query('state'));

        $code = $this->oauth->createAuthCode($user->id, $client->app_id, $redirectUri, $scope);

        $separator = str_contains($redirectUri, '?') ? '&' : '?';
        $url = $redirectUri . $separator . 'code=' . $code;
        if ($state) {
            $url .= '&state=' . $state;
        }

        return redirect($url);
    }
}
