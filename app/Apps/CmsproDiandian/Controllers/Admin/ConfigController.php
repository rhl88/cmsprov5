<?php

namespace App\Apps\CmsproDiandian\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Services\GameConfigService;
use Illuminate\Http\Request;

class ConfigController extends Controller
{
    /**
     * 返回游戏配置页面
     */
    public function index()
    {
        return view('cmspro.diandian::Admin.config.index');
    }

    /**
     * 获取所有游戏配置（key-value映射）
     */
    public function apiShow(Request $request)
    {
        $configService = new GameConfigService();
        $configs = $configService->getAllConfigs();

        return response()->json(['code' => 0, 'msg' => '', 'data' => $configs]);
    }

    /**
     * 保存游戏配置
     */
    public function apiSave(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:100',
            'value' => 'required',
        ], [
            'key.required' => '配置键不能为空',
            'value.required' => '配置值不能为空',
        ]);

        $value = $validated['value'];
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = $decoded !== null ? $decoded : ['value' => $value];
        }
        if (!is_array($value)) {
            $value = ['value' => $value];
        }

        $configService = new GameConfigService();
        $config = $configService->saveConfig($validated['key'], $value);

        return response()->json(['code' => 0, 'msg' => '配置保存成功', 'data' => $config]);
    }

    /**
     * 获取系统状态
     */
    public function apiSystemStatus()
    {
        $configService = new GameConfigService();
        $status = $configService->getSystemStatus();

        return response()->json(['code' => 0, 'msg' => '', 'data' => $status]);
    }
}
