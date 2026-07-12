<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Services\AppealService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AppealController extends Controller
{
    protected $appealService;

    public function __construct(AppealService $appealService)
    {
        $this->appealService = $appealService;
    }

    public function index()
    {
        return view('boxcode::front.appeals');
    }

    public function list(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $params = $request->only(['status', 'page', 'limit']);
        $params['user_id'] = $user->id;
        return response()->json($this->appealService->getList($params));
    }

    public function store(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $data = $request->only(['penalty_id', 'reason']);
        $data['user_id'] = $user->id;
        $data['status'] = 'pending';
        return response()->json($this->appealService->store($data));
    }
}
