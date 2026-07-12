<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\AuthApp;
use App\Apps\Unilogin\Services\OpenPlatformService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AppController
{
    protected OpenPlatformService $openPlatformService;

    public function __construct(OpenPlatformService $openPlatformService)
    {
        $this->openPlatformService = $openPlatformService;
    }

    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $query = AuthApp::orderBy('create_time', 'desc');

            if ($request->has('status')) {
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('keyword')) {
                $keyword = $request->input('keyword');
                $query->where(function ($q) use ($keyword) {
                    $q->where('app_code', 'like', "%{$keyword}%")
                        ->orWhere('app_name', 'like', "%{$keyword}%");
                });
            }

            $perPage = min($request->input('per_page', 15), 50);
            $paginator = $query->paginate($perPage);

            return response()->json(ApiResponse::paginate($paginator));
        }

        return view('unilogin::apps.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'app_code' => 'required|string|max:50|unique:app_unilogin_apps,app_code',
            'app_name' => 'required|string|max:100',
            'app_type' => 'nullable|integer',
            'redirect_uris' => 'nullable|array',
            'allowed_grants' => 'nullable|array',
            'scope' => 'nullable|string|max:255',
            'access_token_ttl' => 'nullable|integer',
            'refresh_token_ttl' => 'nullable|integer',
            'logo' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        try {
            $app = $this->openPlatformService->registerApp($request->all());

            return response()->json(ApiResponse::success($app, '创建成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function update(Request $request, string $id)
    {
        $app = AuthApp::find($id);

        if (!$app) {
            return response()->json(ApiResponse::error(40001, '应用不存在'));
        }

        $request->validate([
            'app_name' => 'nullable|string|max:100',
            'app_type' => 'nullable|integer',
            'redirect_uris' => 'nullable|array',
            'allowed_grants' => 'nullable|array',
            'scope' => 'nullable|string|max:255',
            'access_token_ttl' => 'nullable|integer',
            'refresh_token_ttl' => 'nullable|integer',
            'logo' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $app->fill($request->all());
        $app->save();

        return response()->json(ApiResponse::success($app, '更新成功'));
    }

    public function destroy(string $id)
    {
        $app = AuthApp::find($id);

        if (!$app) {
            return response()->json(ApiResponse::error(40001, '应用不存在'));
        }

        $app->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function status(Request $request, string $id)
    {
        $app = AuthApp::find($id);

        if (!$app) {
            return response()->json(ApiResponse::error(40001, '应用不存在'));
        }

        $request->validate([
            'status' => 'required|integer|in:0,1,2,3',
            'reject_reason' => 'nullable|string',
        ]);

        $app->status = $request->input('status');
        if ($request->has('reject_reason')) {
            $app->reject_reason = $request->input('reject_reason');
        }
        $app->save();

        return response()->json(ApiResponse::success($app, '状态更新成功'));
    }

    public function secret(string $id)
    {
        $app = AuthApp::find($id);

        if (!$app) {
            return response()->json(ApiResponse::error(40001, '应用不存在'));
        }

        try {
            $newSecret = $this->openPlatformService->resetSecret((int) $id);

            return response()->json(ApiResponse::success([
                'app_secret' => $newSecret,
            ], '密钥已重置'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
