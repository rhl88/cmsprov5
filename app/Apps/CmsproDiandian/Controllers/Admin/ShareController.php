<?php

namespace App\Apps\CmsproDiandian\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\ShareRecord;
use App\Apps\CmsproDiandian\Models\GameConfig;
use Illuminate\Http\Request;

class ShareController extends Controller
{
    /**
     * 返回分享管理页面
     */
    public function index()
    {
        return view('cmspro.diandian::Admin.shares.index');
    }

    /**
     * 分享记录列表API（Layui table格式）
     */
    public function apiList(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $records = ShareRecord::with(['sharer:id,username', 'invitee:id,username'])
            ->orderBy('id', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $records->total(),
            'data' => $records->items(),
        ]);
    }

    /**
     * 获取分享设置
     */
    public function apiSettings()
    {
        $settings = GameConfig::getValue('share_settings', [
            'share_star_amount' => 0,
            'daily_share_limit' => 0,
            'invitee_star_amount' => 0,
            'sharer_reward_amount' => 0,
        ]);

        return response()->json(['code' => 0, 'msg' => '', 'data' => $settings]);
    }

    /**
     * 保存分享设置
     */
    public function apiSaveSettings(Request $request)
    {
        $validated = $request->validate([
            'share_star_amount' => 'required|integer',
            'daily_share_limit' => 'required|integer',
            'invitee_star_amount' => 'required|integer',
            'sharer_reward_amount' => 'required|integer',
        ], [
            'share_star_amount.required' => '分享星星数量不能为空',
            'share_star_amount.integer' => '分享星星数量必须为整数',
            'daily_share_limit.required' => '每日分享限制不能为空',
            'daily_share_limit.integer' => '每日分享限制必须为整数',
            'invitee_star_amount.required' => '被邀请者星星数量不能为空',
            'invitee_star_amount.integer' => '被邀请者星星数量必须为整数',
            'sharer_reward_amount.required' => '邀请者奖励数量不能为空',
            'sharer_reward_amount.integer' => '邀请者奖励数量必须为整数',
        ]);

        GameConfig::setValue('share_settings', $validated);

        return response()->json(['code' => 0, 'msg' => '分享设置保存成功']);
    }
}
