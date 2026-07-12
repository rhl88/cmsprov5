<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Models\Developer;
use App\Apps\Boxcode\Services\DeveloperService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DeveloperController extends Controller
{
    protected $developerService;

    public function __construct(DeveloperService $developerService)
    {
        $this->developerService = $developerService;
    }

    public function show($slug)
    {
        $developer = Developer::where('slug', $slug)
            ->where('status', 'approved')
            ->with(['software' => function ($query) {
                $query->where('status', 'approved')->orderBy('create_time', 'desc');
            }])
            ->first();

        if (!$developer) {
            abort(404);
        }
        return view('boxcode::front.developer.profile', ['developer' => $developer]);
    }

    public function list(Request $request)
    {
        $params = $request->only(['status', 'keyword', 'page', 'limit']);
        $params['status'] = 'approved';
        return response()->json($this->developerService->getList($params));
    }

    public function detail($slug)
    {
        $developer = Developer::where('slug', $slug)
            ->where('status', 'approved')
            ->first();

        if (!$developer) {
            return response()->json(['code' => 40302, 'msg' => '开发者不存在']);
        }
        return response()->json(['code' => 0, 'msg' => 'success', 'data' => $developer]);
    }

    public function apply(Request $request)
    {
        $user = auth('web')->user();
        if (!$user) {
            return response()->json(['code' => 401, 'msg' => '请先登录']);
        }
        $data = $request->only(['name', 'slug', 'bio', 'type', 'website']);
        return response()->json($this->developerService->apply($user->id, $data));
    }

    public function applyPage()
    {
        $user = auth('web')->user();
        $developer = null;
        if ($user) {
            $developer = Developer::where('user_id', $user->id)->first();
        }
        return view('boxcode::front.developer-apply', ['developer' => $developer]);
    }
}
