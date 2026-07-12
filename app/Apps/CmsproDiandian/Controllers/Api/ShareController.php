<?php

namespace App\Apps\CmsproDiandian\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\GameConfig;
use App\Apps\CmsproDiandian\Models\GameUser;
use App\Apps\CmsproDiandian\Models\ShareRecord;
use App\Apps\CmsproDiandian\Models\GameState;
use Illuminate\Http\Request;

class ShareController extends Controller
{
    /**
     * 创建分享记录
     */
    public function create(Request $request)
    {
        $user = $request->attributes->get('game_user');

        // 读取分享配置
        $shareSettings = GameConfig::getValue('share_settings', [
            'daily_share_limit' => 10,
        ]);
        $dailyLimit = $shareSettings['daily_share_limit'] ?? 10;

        // 检查今日分享次数
        $todayCount = ShareRecord::where('sharer_id', $user->id)
            ->whereDate('share_time', now()->toDateString())
            ->count();

        if ($todayCount >= $dailyLimit) {
            return response()->json(['code' => 1, 'msg' => '今日分享次数已达上限']);
        }

        // 创建分享记录
        $shareId = 'share_' . uniqid();
        ShareRecord::create([
            'share_id' => $shareId,
            'sharer_id' => $user->id,
            'share_time' => now()->format('Y-m-d H:i:s'),
            'status' => 'pending',
        ]);

        return response()->json([
            'code' => 0,
            'msg' => '分享创建成功',
            'data' => ['share_id' => $shareId],
        ]);
    }

    /**
     * 邀请（被分享者点击链接）
     */
    public function invite(Request $request)
    {
        $validated = $request->validate([
            'share_id' => 'required',
        ], [
            'share_id.required' => '分享ID不能为空',
        ]);

        $record = ShareRecord::where('share_id', $validated['share_id'])->first();

        if (!$record) {
            return response()->json(['code' => 1, 'msg' => '分享记录不存在']);
        }

        if ($record->status !== 'pending') {
            return response()->json(['code' => 1, 'msg' => '该分享链接已失效']);
        }

        if (!empty($record->invitee_id)) {
            return response()->json(['code' => 1, 'msg' => '该分享链接已被使用']);
        }

        // 获取当前登录用户作为被邀请者
        $invitee = $request->attributes->get('game_user');
        if (!$invitee) {
            return response()->json(['code' => 1, 'msg' => '请先登录']);
        }

        // 不能使用自己的分享链接
        if ($invitee->id === $record->sharer_id) {
            return response()->json(['code' => 1, 'msg' => '不能使用自己的分享链接']);
        }

        // 更新分享记录
        $record->update([
            'invitee_id' => $invitee->id,
            'invite_time' => now()->format('Y-m-d H:i:s'),
            'status' => 'completed',
        ]);

        // 发放分享奖励
        $shareSettings = GameConfig::getValue('share_settings', [
            'invitee_star_amount' => 50,
            'sharer_reward_amount' => 30,
        ]);

        $inviteeStarAmount = $shareSettings['invitee_star_amount'] ?? 50;
        $sharerRewardAmount = $shareSettings['sharer_reward_amount'] ?? 30;

        // 被邀请者增加星尘
        $inviteeState = GameState::where('user_id', $invitee->id)->first();
        if ($inviteeState) {
            $inviteeState->star = $inviteeState->star + $inviteeStarAmount;
            $inviteeState->save();
        }

        // 分享者增加星尘
        $sharerState = GameState::where('user_id', $record->sharer_id)->first();
        if ($sharerState) {
            $sharerState->star = $sharerState->star + $sharerRewardAmount;
            $sharerState->save();
        }

        return response()->json([
            'code' => 0,
            'msg' => '邀请成功',
            'data' => [
                'invitee_star_amount' => $inviteeStarAmount,
                'sharer_reward_amount' => $sharerRewardAmount,
            ],
        ]);
    }

    /**
     * 获取用户的分享记录列表
     */
    public function list(Request $request)
    {
        $user = $request->attributes->get('game_user');

        $records = ShareRecord::where('sharer_id', $user->id)
            ->orderBy('share_time', 'desc')
            ->get();

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $records,
        ]);
    }
}
