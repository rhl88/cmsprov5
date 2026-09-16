<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * 后台界面主题设置
 *
 * 管理 Pear Admin 设置面板（菜单风格/顶栏风格/主题颜色/更多设置）的持久化存储。
 * 按管理员隔离：个人设置保存到 admin_users.theme_settings（JSON），
 * 读取优先级为「当前管理员个人设置 > config_items 系统级值 > 代码内置默认值」，
 * 管理员未设置时使用默认值，设置后仅对本人生效（A 管理员设置不影响 B 管理员）。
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

    /**
     * 主题设置项内置默认值（与 Pear Admin config.json 的 theme 默认保持一致）。
     * config_items 缺失记录时（如旧版本升级未写入）由此兜底，避免前端拿到空值导致主题丢失。
     * 迁移 2026_09_09_000001 创建配置项时也引用此常量，保证默认值单一来源。
     */
    public const DEFAULTS = [
        'theme_menu' => 'dark-theme',
        'theme_header' => 'dark-theme',
        'theme_color' => '3',
        'theme_banner' => '0',
        'theme_footer' => '1',
        'theme_control' => '1',
        'theme_multi_tab' => '1',
        'theme_dark' => '0',
    ];

    /**
     * 读取指定管理员的合并主题设置（全量返回白名单内所有 key，保证值始终有效）。
     *
     * 优先级：个人设置（admin_users.theme_settings）> 系统级值（config_items theme 分组）> 内置默认值。
     *
     * @return array<string, string>
     */
    public static function mergedSettings(?AdminUser $user): array
    {
        $system = DB::table('config_items')
            ->whereIn('code', self::ALLOWED_KEYS)
            ->where('status', 1)
            ->pluck('value', 'code')
            ->toArray();

        $personal = $user?->theme_settings ?? [];

        $merged = [];
        foreach (self::ALLOWED_KEYS as $key) {
            $value = $personal[$key] ?? $system[$key] ?? self::DEFAULTS[$key];
            $merged[$key] = (string) $value;
        }

        return $merged;
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'message' => 'ok',
            'data' => self::mergedSettings(auth('admin')->user()),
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

        // 写入当前管理员的个人设置（合并已有项），不写 config_items，实现管理员间隔离。
        // 用实例 save() 而非静态 update，保证当前请求内的 user 实例属性同步为新值
        $user = auth('admin')->user();
        if ($user) {
            $personal = $user->theme_settings ?? [];
            foreach ($updates as $code => $value) {
                $personal[$code] = $value;
            }
            $user->theme_settings = $personal;
            $user->save();
        }

        return response()->json([
            'code' => 0,
            'message' => '设置已保存',
        ]);
    }
}
