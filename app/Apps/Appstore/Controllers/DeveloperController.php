<?php

namespace App\Apps\Appstore\Controllers;

use App\Apps\Appstore\Models\MarketDeveloper;
use App\Apps\Appstore\Services\MarketAppService;
use App\Http\Responses\ApiResponse;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DeveloperController
{
    protected MarketAppService $service;

    public function __construct(MarketAppService $service)
    {
        $this->service = $service;
    }

    public function showRegister()
    {
        $developer = Auth::guard('developer')->user();
        if ($developer) {
            return redirect('/market/developer/apps');
        }
        return view('appstore::developer.register');
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:50|regex:/^[a-z][a-z0-9]*$/|unique:app_appstore_developers,username',
            'email' => 'required|email|max:100|unique:app_appstore_developers,email',
            'password' => 'required|string|min:6|max:50|confirmed',
            'real_name' => 'nullable|string|max:50',
            'phone' => 'nullable|string|max:20',
            'company' => 'nullable|string|max:100',
            'url' => 'nullable|url|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40001, $validator->errors()->first()));
        }

        $developer = MarketDeveloper::create($request->only([
            'username', 'email', 'password', 'real_name', 'phone', 'company', 'url',
        ]));

        Auth::guard('developer')->login($developer);

        return response()->json(ApiResponse::success($developer, '注册成功'));
    }

    public function showLogin()
    {
        $developer = Auth::guard('developer')->user();
        if ($developer) {
            return redirect('/market/developer/apps');
        }
        return view('appstore::developer.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40001, $validator->errors()->first()));
        }

        $credentials = $request->only('username', 'password');

        if (!Auth::guard('developer')->attempt($credentials)) {
            return response()->json(ApiResponse::error(40001, '用户名或密码错误'));
        }

        $developer = Auth::guard('developer')->user();

        if (!$developer->isActive()) {
            Auth::guard('developer')->logout();
            return response()->json(ApiResponse::error(40003, '账号已被禁用'));
        }

        $developer->update(['last_login_time' => now()]);

        return response()->json(ApiResponse::success($developer, '登录成功'));
    }

    public function logout()
    {
        Auth::guard('developer')->logout();
        return response()->json(ApiResponse::success(null, '退出成功'));
    }

    public function apps()
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return redirect('/market/developer/login');
        }
        return view('appstore::developer.apps', ['developer' => $developer]);
    }

    public function getProfile()
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        return response()->json(ApiResponse::success($developer));
    }

    public function appList()
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        return response()->json($this->service->getDeveloperApps($developer->id));
    }

    public function showSubmit()
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return redirect('/market/developer/login');
        }
        return view('appstore::developer.submit', ['developer' => $developer]);
    }

    public function submit(Request $request)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }

        // 市场提交强制新格式：开发者标识.应用标识（如 cmspro.blog）
        // 安装器（AppInstallerService）兼容旧格式（如 onlinepay），此处仅管控市场提交入口
        $request->validate([
            'app_name' => 'required|string|max:50|regex:/^[a-z][a-z0-9_]*$/',
            'app_id' => 'required|string|max:64|regex:/^[a-z][a-z0-9]*\.[a-z][a-z0-9_]*$/',
            'name' => 'required|string|max:100',
            'version' => 'required|string|max:32',
            'package' => 'required|file|max:51200',
        ]);

        $file = $request->file('package');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(ApiResponse::error(40001, '仅支持 .zip 格式的应用包'));
        }

        $data = $request->except('package');

        if ($request->hasFile('package')) {
            $parseResult = $this->service->uploadAndParsePackage($request->file('package'));
            if ($parseResult['code'] !== 0) {
                return response()->json($parseResult);
            }
            $data['temp_path'] = $parseResult['data']['temp_path'];
        }

        $result = $this->service->submitApp($developer->id, $data);

        return response()->json($result);
    }

    public function versions(Request $request, $appId)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return redirect('/market/developer/login');
        }
        return view('appstore::developer.versions', ['appId' => $appId, 'developer' => $developer]);
    }

    public function appForm(Request $request)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return redirect('/market/developer/login');
        }
        $appId = $request->get('app_id');
        $app = null;
        if ($appId) {
            $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $appId)->where('developer_id', $developer->id)->firstOrFail();
        }
        return view('appstore::developer.app-form', ['app' => $app, 'developer' => $developer]);
    }

    public function updateApp(Request $request, $id)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $result = $this->service->updateDeveloperApp($id, $developer->id, $request->all());
        return response()->json($result);
    }

    public function appShow($appId)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $app = \App\Apps\Appstore\Models\MarketApp::with('category')
            ->where('app_id', $appId)
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }
        return response()->json(ApiResponse::success($app));
    }

    public function versionList($appId)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $appId)
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }
        return response()->json($this->service->getVersions($appId));
    }

    public function versionStore(Request $request)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $request->validate([
            'app_id' => 'required|string',
            'version' => 'required|string|max:32',
        ]);
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $request->input('app_id'))
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(50006, '应用不存在'));
        }
        return response()->json($this->service->storeVersion($request->all()));
    }

    public function versionDestroy($id)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $version = \App\Apps\Appstore\Models\MarketAppVersion::find($id);
        if (!$version) {
            return response()->json(ApiResponse::error(50006, '版本不存在'));
        }
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $version->app_id)
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(40001, '无权操作'));
        }
        return response()->json($this->service->destroyVersion($id));
    }

    public function uploadVersionPackage(Request $request, $versionId)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $version = \App\Apps\Appstore\Models\MarketAppVersion::find($versionId);
        if (!$version) {
            return response()->json(ApiResponse::error(50006, '版本不存在'));
        }
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $version->app_id)
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(40001, '无权操作'));
        }
        $file = $request->file('package');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(ApiResponse::error(40001, '仅支持 .zip 格式的应用包'));
        }
        return response()->json($this->service->uploadVersionPackage($versionId, $file));
    }

    public function versionPublish($id)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $version = \App\Apps\Appstore\Models\MarketAppVersion::find($id);
        if (!$version) {
            return response()->json(ApiResponse::error(50006, '版本不存在'));
        }
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $version->app_id)
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(40001, '无权操作'));
        }
        return response()->json($this->service->publishVersion($id));
    }

    public function versionUnpublish($id)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $version = \App\Apps\Appstore\Models\MarketAppVersion::find($id);
        if (!$version) {
            return response()->json(ApiResponse::error(50006, '版本不存在'));
        }
        $app = \App\Apps\Appstore\Models\MarketApp::where('app_id', $version->app_id)
            ->where('developer_id', $developer->id)
            ->first();
        if (!$app) {
            return response()->json(ApiResponse::error(40001, '无权操作'));
        }
        return response()->json($this->service->unpublishVersion($id));
    }

    public function categoryList()
    {
        return response()->json($this->service->getCategories());
    }

    public function offlineApp($appId)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        return response()->json($this->service->offlineApp($appId, $developer->id));
    }

    public function onlineApp($appId)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        return response()->json($this->service->onlineApp($appId, $developer->id));
    }

    public function changePassword(Request $request)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $validator = Validator::make($request->all(), [
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6',
        ]);
        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40002, $validator->errors()->first()));
        }
        if (!Hash::check($request->input('old_password'), $developer->password)) {
            return response()->json(ApiResponse::error(50008, '当前密码不正确'));
        }
        $developer->update(['password' => Hash::make($request->input('new_password'))]);

        return response()->json(ApiResponse::success(null, '密码修改成功'));
    }

    public function updateProfile(Request $request)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $validator = Validator::make($request->all(), [
            'company' => 'nullable|string|max:100',
            'url' => 'nullable|url|max:255',
            'avatar' => 'nullable|string|max:255',
        ]);
        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40002, $validator->errors()->first()));
        }
        $data = $request->only(['company', 'url', 'avatar']);
        $data = array_filter($data, function ($v) { return $v !== null && $v !== ''; });
        $developer->update($data);

        return response()->json(ApiResponse::success($developer->fresh(), '资料更新成功'));
    }

    public function uploadAvatar(Request $request)
    {
        $developer = Auth::guard('developer')->user();
        if (!$developer) {
            return response()->json(ApiResponse::error(40001, '请先登录'));
        }
        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|image|mimes:jpg,jpeg,png,gif,webp|max:5120',
        ]);
        $attachmentService = new AttachmentService();
        $files = $request->file('files');
        $results = [];
        foreach ($files as $file) {
            $result = $attachmentService->upload($file, null);
            if ($result['code'] === 0) {
                $results[] = $result['data'];
            }
        }

        return response()->json([
            'code' => 0,
            'message' => count($results) > 0 ? '上传成功' : '上传失败',
            'data' => ['success' => $results, 'failed' => []],
        ]);
    }

    public function earnings()
    {
        return view('appstore::developer.earnings');
    }

    public function withdrawals()
    {
        return view('appstore::developer.withdrawals');
    }

    public function withdrawalAccount()
    {
        return view('appstore::developer.withdrawal-account');
    }
}
