<?php

namespace App\Apps\CmsproDiandian\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\LevelConfig;

class LevelController extends Controller
{
    /**
     * 获取所有启用的等级配置
     */
    public function list()
    {
        $levels = LevelConfig::where('status', 1)
            ->orderBy('level_id')
            ->get();

        return response()->json([
            'code' => 0,
            'data' => $levels,
        ]);
    }
}
