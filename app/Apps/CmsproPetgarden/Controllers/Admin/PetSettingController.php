<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\PetSetting;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PetSettingController extends Controller
{
    /**
     * 获取所有宠物设置
     */
    public function index()
    {
        $settings = PetSetting::orderBy('setting_type')->get();
        return response()->json(ApiResponse::success($settings));
    }

    /**
     * 获取指定类型的宠物设置
     */
    public function show(string $type)
    {
        $setting = PetSetting::where('setting_type', $type)->first();
        if (!$setting) {
            return response()->json(ApiResponse::error(40401, '设置类型不存在'));
        }
        return response()->json(ApiResponse::success($setting));
    }

    /**
     * 更新指定类型的宠物设置
     */
    public function update(Request $request, string $type)
    {
        $allowedTypes = ['hunger', 'mood', 'rest'];
        if (!in_array($type, $allowedTypes)) {
            return response()->json(ApiResponse::error(40001, '无效的设置类型'));
        }

        $data = $request->validate([
            'setting_value' => 'required|array',
        ]);

        $setting = PetSetting::updateOrCreate(
            ['setting_type' => $type],
            ['setting_value' => $data['setting_value']]
        );

        return response()->json(ApiResponse::success($setting, '更新成功'));
    }
}
