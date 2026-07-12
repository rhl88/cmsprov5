<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\SystemSetting;
use App\Apps\Unilogin\Services\SystemSettingService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class SystemSettingController
{
    protected SystemSettingService $settingService;

    public function __construct(SystemSettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $settings = SystemSetting::all()->groupBy('category');

            return response()->json(ApiResponse::success($settings));
        }

        $settings = SystemSetting::all()->groupBy('category');

        return view('unilogin::settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'required|string',
            'settings.*.category' => 'nullable|string',
        ]);

        try {
            foreach ($request->input('settings') as $item) {
                $this->settingService->set(
                    $item['key'],
                    $item['value']
                );
            }

            return response()->json(ApiResponse::success(null, '设置更新成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function backup()
    {
        try {
            $data = $this->settingService->backup();

            return response()->json(ApiResponse::success($data, '备份成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function reset(Request $request)
    {
        $category = $request->input('category', 'all');

        try {
            $this->settingService->reset($category);

            return response()->json(ApiResponse::success(null, '设置已重置'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
