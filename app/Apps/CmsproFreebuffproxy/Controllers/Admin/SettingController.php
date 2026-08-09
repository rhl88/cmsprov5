<?php

namespace App\Apps\CmsproFreebuffproxy\Controllers\Admin;

use App\Apps\CmsproFreebuffproxy\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingController extends Controller
{
    protected SettingService $settingService;

    public function __construct()
    {
        $this->settingService = app(SettingService::class);
    }

    /**
     * 配置管理页
     */
    public function index()
    {
        $settings = $this->settingService->getAllWithMeta();
        $proxyPrefix = config('apps.cmspro.freebuffproxy.proxy_prefix', 'v1');

        return view('cmspro.freebuffproxy::Admin.setting', compact('settings', 'proxyPrefix'));
    }

    /**
     * 保存配置
     */
    public function save(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings'             => 'required|array',
            'settings.*.code'      => 'required|string|max:150',
            'settings.*.value'     => 'nullable|string',
        ]);

        // 白名单：仅允许配置文件中已定义的配置键
        $allowedCodes = array_keys(config('apps.cmspro.freebuffproxy', []));

        foreach ($validated['settings'] as $item) {
            $code = $item['code'];
            if (!in_array($code, $allowedCodes, true)) {
                continue;
            }
            $value = $item['value'] ?? '';
            $this->settingService->set($code, $value);
            config(['apps.cmspro.freebuffproxy.' . $code => $value]);
        }

        return response()->json(['code' => 0, 'message' => '配置已保存']);
    }
}
