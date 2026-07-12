<?php

namespace App\Apps\CmsproComment\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class SettingController extends Controller
{
    private const CONFIG_PREFIX = 'app_cmspro_comment_';

    /**
     * 设置页面
     */
    public function index()
    {
        $configKeys = [
            'need_review', 'enable_anonymous', 'enable_user_terminal',
            'max_depth', 'per_page', 'enable_like', 'enable_dislike',
            'sensitive_words', 'comment_interval',
        ];

        $configs = [];
        foreach ($configKeys as $key) {
            $item = ConfigItem::where('code', self::CONFIG_PREFIX . $key)->first();
            $configs[$key] = $item ? $item->value : config('apps.cmspro.comment.' . $key, '');
        }

        return view('cmspro.comment::Admin.settings.index', compact('configs'));
    }

    /**
     * 获取设置API
     */
    public function getSettings()
    {
        $configKeys = [
            'need_review', 'enable_anonymous', 'enable_user_terminal',
            'max_depth', 'per_page', 'enable_like', 'enable_dislike',
            'sensitive_words', 'comment_interval',
        ];

        $configs = [];
        foreach ($configKeys as $key) {
            $item = ConfigItem::where('code', self::CONFIG_PREFIX . $key)->first();
            $configs[$key] = $item ? $item->value : config('apps.cmspro.comment.' . $key, '');
        }

        return response()->json(['code' => 0, 'msg' => '', 'data' => $configs]);
    }

    /**
     * 更新设置
     */
    public function update(Request $request)
    {
        $data = $request->all();

        foreach ($data as $key => $value) {
            $code = self::CONFIG_PREFIX . $key;
            ConfigItem::where('code', $code)->update(['value' => $value]);
        }

        Artisan::call('route:clear');
        Artisan::call('config:clear');

        return response()->json(['code' => 0, 'msg' => '配置更新成功', 'data' => null]);
    }
}
