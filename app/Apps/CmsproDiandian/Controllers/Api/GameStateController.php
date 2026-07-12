<?php

namespace App\Apps\CmsproDiandian\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Services\GameStateService;
use Illuminate\Http\Request;

class GameStateController extends Controller
{
    /**
     * 同步游戏状态
     */
    public function sync(Request $request)
    {
        $user = $request->attributes->get('game_user');

        $validated = $request->validate([
            'score' => 'nullable|integer',
            'star' => 'nullable|integer',
            'max_level' => 'nullable|integer',
            'auto_speed' => 'nullable|integer',
            'luck_time' => 'nullable|integer',
            'audio' => 'nullable|integer',
            'vibrate' => 'nullable|integer',
        ], [
            'score.integer' => '分数必须为整数',
            'star.integer' => '星尘必须为整数',
            'max_level.integer' => '等级必须为整数',
            'auto_speed.integer' => '自动速度必须为整数',
            'luck_time.integer' => '幸运时间必须为整数',
            'audio.integer' => '音频设置必须为整数',
            'vibrate.integer' => '震动设置必须为整数',
        ]);

        $stateService = new GameStateService();
        $state = $stateService->syncState($user, $validated);

        return response()->json([
            'code' => 0,
            'msg' => '同步成功',
            'data' => $state,
        ]);
    }

    /**
     * 获取星球状态
     */
    public function getStars(Request $request)
    {
        $user = $request->attributes->get('game_user');

        $stateService = new GameStateService();
        $starState = $stateService->getStarState($user);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $starState,
        ]);
    }

    /**
     * 同步星球状态
     */
    public function syncStars(Request $request)
    {
        $user = $request->attributes->get('game_user');

        $validated = $request->validate([
            'star_data' => 'required|string',
        ], [
            'star_data.required' => '星球数据不能为空',
            'star_data.string' => '星球数据格式无效',
        ]);

        $stateService = new GameStateService();
        $starState = $stateService->syncStarState($user, $validated['star_data']);

        return response()->json([
            'code' => 0,
            'msg' => '同步成功',
            'data' => $starState,
        ]);
    }
}
