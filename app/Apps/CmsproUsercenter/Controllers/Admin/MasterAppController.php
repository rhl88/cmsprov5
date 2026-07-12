<?php

namespace App\Apps\CmsproUsercenter\Controllers\Admin;

use App\Apps\CmsproUsercenter\Models\MasterApp;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MasterAppController extends Controller
{
    /**
     * 从站管理页面
     */
    public function index()
    {
        return view('cmspro.usercenter::Admin.apps');
    }

    /**
     * 从站列表
     */
    public function list(Request $request)
    {
        $query = MasterApp::query();

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('app_name', 'like', "%{$keyword}%")
                    ->orWhere('app_id', 'like', "%{$keyword}%")
                    ->orWhere('site_url', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $list = $query->orderBy('id', 'desc')->paginate($request->input('limit', 15));

        return response()->json([
            'code' => 0,
            'count' => $list->total(),
            'data' => $list->items(),
        ]);
    }

    /**
     * 新增从站
     */
    public function store(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:100',
            'site_url' => 'required|url|max:500',
            'callback_url' => 'required|url|max:500',
            'sync_callback_url' => 'nullable|url|max:500',
        ]);

        $plainSecret = MasterApp::generateAppSecret();

        $app = MasterApp::create([
            'app_id' => MasterApp::generateAppId(),
            'app_secret' => encrypt($plainSecret),
            'app_name' => $request->input('app_name'),
            'site_url' => $request->input('site_url'),
            'callback_url' => $request->input('callback_url'),
            'sync_callback_url' => $request->input('sync_callback_url'),
            'allowed_scopes' => $request->input('allowed_scopes', 'user,points,finance'),
            'status' => 1,
        ]);

        return response()->json([
            'code' => 0,
            'message' => '创建成功',
            'data' => [
                'app_id' => $app->app_id,
                'app_secret' => $plainSecret,
            ],
        ]);
    }

    /**
     * 从站详情
     */
    public function show($id)
    {
        $app = MasterApp::findOrFail($id);
        return response()->json(['code' => 0, 'data' => $app]);
    }

    /**
     * 更新从站
     */
    public function update(Request $request, $id)
    {
        $app = MasterApp::findOrFail($id);

        $request->validate([
            'app_name' => 'sometimes|string|max:100',
            'site_url' => 'sometimes|url|max:500',
            'callback_url' => 'sometimes|url|max:500',
            'sync_callback_url' => 'nullable|url|max:500',
            'allowed_scopes' => 'sometimes|string|max:255',
        ]);

        $app->update($request->only([
            'app_name', 'site_url', 'callback_url', 'sync_callback_url', 'allowed_scopes',
        ]));

        return response()->json(['code' => 0, 'message' => '更新成功']);
    }

    /**
     * 删除从站
     */
    public function destroy($id)
    {
        $app = MasterApp::findOrFail($id);
        $app->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 重置密钥
     */
    public function resetSecret($id)
    {
        $app = MasterApp::findOrFail($id);
        $plainSecret = MasterApp::generateAppSecret();
        $app->update(['app_secret' => encrypt($plainSecret)]);

        return response()->json([
            'code' => 0,
            'message' => '密钥已重置',
            'data' => ['app_secret' => $plainSecret],
        ]);
    }

    /**
     * 更新状态
     */
    public function updateStatus(Request $request, $id)
    {
        $app = MasterApp::findOrFail($id);
        $app->update(['status' => $request->input('status', 0)]);

        return response()->json(['code' => 0, 'message' => '状态已更新']);
    }
}
