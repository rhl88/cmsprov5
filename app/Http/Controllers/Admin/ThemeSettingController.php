<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * 后台界面主题设置
 *
 * 管理 Pear Admin 设置面板（菜单风格/顶栏风格/主题颜色/更多设置）的持久化存储，
 * 设置值保存到系统配置（config_items，theme 分组），浏览器端不做本地记录。
 */
class ThemeSettingController extends Controller
{
    /** 允许读写的主题设置项 code 白名单 */
    private const ALLOWED_KEYS = [
        'theme_menu',
        'theme_header',
        'theme_color',
        'theme_banner',
        'theme_footer',
        'theme_control',
        'theme_multi_tab',
        'theme_dark',
    ];

    public function show(): JsonResponse
    {
        $items = DB::table('config_items')
            ->whereIn('code', self::ALLOWED_KEYS)
            ->where('status', 1)
            ->pluck('value', 'code');

        return response()->json([
            'code' => 0,
            'message' => 'ok',
            'data' => $items,
        ]);
    }

    public function update(): JsonResponse
    {
        $input = request()->input('settings', []);

        if (! is_array($input)) {
            return response()->json([
                'code' => 1,
                'message' => '参数格式错误',
            ]);
        }

        // 仅允许白名单内的 key，且值必须是标量（防注入/防脏数据）
        $updates = [];
        foreach (self::ALLOWED_KEYS as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $value = $input[$key];
            if (! is_scalar($value)) {
                continue;
            }
            $updates[$key] = (string) $value;
        }

        if (empty($updates)) {
            return response()->json([
                'code' => 1,
                'message' => '无有效设置项',
            ]);
        }

        foreach ($updates as $code => $value) {
            DB::table('config_items')
                ->where('code', $code)
                ->where('status', 1)
                ->update([
                    'value' => $value,
                    'update_time' => now(),
                ]);
        }

        return response()->json([
            'code' => 0,
            'message' => '设置已保存',
        ]);
    }
}
