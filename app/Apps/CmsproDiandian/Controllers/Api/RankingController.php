<?php

namespace App\Apps\CmsproDiandian\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Services\GameStateService;
use Illuminate\Http\Request;

class RankingController extends Controller
{
    /**
     * 获取排行榜
     */
    public function list(Request $request)
    {
        $validated = $request->validate([
            'type' => 'nullable|in:level,score',
        ], [
            'type.in' => '排行榜类型无效，仅支持 level 或 score',
        ]);

        $type = $validated['type'] ?? 'level';

        $stateService = new GameStateService();
        $ranking = $stateService->getRanking($type);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $ranking,
        ]);
    }
}
