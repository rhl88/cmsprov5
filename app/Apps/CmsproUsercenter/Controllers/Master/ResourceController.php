<?php

namespace App\Apps\CmsproUsercenter\Controllers\Master;

use App\Apps\CmsproUsercenter\Services\OAuthService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ResourceController extends Controller
{
    protected OAuthService $oauth;

    public function __construct(OAuthService $oauth)
    {
        $this->oauth = $oauth;
    }

    /**
     * 获取用户信息
     */
    public function userinfo(Request $request)
    {
        $tokenData = $request->attributes->get('usercenter_token');
        $userInfo = $this->oauth->getUserInfo($tokenData['user_id']);

        if (!$userInfo) {
            return response()->json(['error' => 'user_not_found'], 404);
        }

        return response()->json($userInfo);
    }

    /**
     * 获取积分数据
     */
    public function points(Request $request)
    {
        $tokenData = $request->attributes->get('usercenter_token');

        if (!in_array('points', explode(',', $tokenData['scope']))) {
            return response()->json(['error' => 'insufficient_scope'], 403);
        }

        $sinceId = (int) $request->query('since_id', 0);
        $data = $this->oauth->getUserPointsData($tokenData['user_id'], $sinceId);

        if ($data === null) {
            return response()->json(['accounts' => [], 'types' => [], 'transactions' => [], 'last_transaction_id' => 0]);
        }

        return response()->json($data);
    }

    /**
     * 获取财务数据
     */
    public function finance(Request $request)
    {
        $tokenData = $request->attributes->get('usercenter_token');

        if (!in_array('finance', explode(',', $tokenData['scope']))) {
            return response()->json(['error' => 'insufficient_scope'], 403);
        }

        $sinceId = (int) $request->query('since_id', 0);
        $data = $this->oauth->getUserFinanceData($tokenData['user_id'], $sinceId);

        if ($data === null) {
            return response()->json(['accounts' => [], 'types' => [], 'transactions' => [], 'last_transaction_id' => 0]);
        }

        return response()->json($data);
    }
}
