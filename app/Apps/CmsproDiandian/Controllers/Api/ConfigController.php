<?php

namespace App\Apps\CmsproDiandian\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\GameConfig;
use App\Apps\CmsproDiandian\Services\GameConfigService;

class ConfigController extends Controller
{
    /**
     * 获取所有游戏配置
     */
    public function get()
    {
        $configService = new GameConfigService();
        $configs = $configService->getAllConfigs();

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $configs,
        ]);
    }

    /**
     * 获取公告内容
     */
    public function announcement()
    {
        $announcement = GameConfig::getValue('announcement', []);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $announcement,
        ]);
    }

    /**
     * 获取游戏介绍
     */
    public function gameIntro()
    {
        $gameIntro = GameConfig::getValue('game_intro', []);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $gameIntro,
        ]);
    }
}
