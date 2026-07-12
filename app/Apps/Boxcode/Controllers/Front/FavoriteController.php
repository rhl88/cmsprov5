<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Services\FavoriteService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FavoriteController extends Controller
{
    protected $favoriteService;

    public function __construct(FavoriteService $favoriteService)
    {
        $this->favoriteService = $favoriteService;
    }

    public function index(Request $request)
    {
        return view('boxcode::front.favorites');
    }

    public function list(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $params = $request->only(['page', 'limit']);
        return response()->json($this->favoriteService->index($user->id, $params));
    }

    public function store(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $softwareId = $request->input('software_id');
        return response()->json($this->favoriteService->store($user->id, $softwareId));
    }

    public function destroy($softwareId)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        return response()->json($this->favoriteService->destroy($user->id, $softwareId));
    }
}
