<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Services\PenaltyService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PenaltyController extends Controller
{
    protected $penaltyService;

    public function __construct(PenaltyService $penaltyService)
    {
        $this->penaltyService = $penaltyService;
    }

    public function myList(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $params = $request->only(['page', 'limit']);
        $params['user_id'] = $user->id;
        return response()->json($this->penaltyService->getList($params));
    }
}
