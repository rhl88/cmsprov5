<?php

namespace App\Apps\CmsproNav\Services;

use App\Apps\CmsproNav\Models\NavTheme;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * 导航风格服务
 *
 * 职责：
 * - 维护内置 5 风格的完整 CSS 变量表（与 Assets/css/theme-*.css 一致）
 * - 提供变量定义清单，供后台表单渲染与校验
 * - 解析前台 theme 配置（内置文件 / 自定义动态 CSS / 默认）
 * - 合并基础风格变量与自定义覆盖、构建 CSS 文本
 * - 提供自定义风格 CSS 缓存键与动态 CSS 路由 URL
 */
class ThemeService
{
    /**
     * 内置风格标识白名单（default 为默认蓝色，无需独立主题文件）
     */
    public const BUILTIN_KEYS = ['default', 'green', 'purple', 'orange', 'dark'];

    /**
     * 内置风格中需要额外加载静态主题文件的标识
     */
    public const BUILTIN_THEME_FILES = ['green', 'purple', 'orange', 'dark'];

    /**
     * 自定义风格标识前缀
     */
    public const CUSTOM_PREFIX = 'custom_';

    /**
     * CSS 内容缓存时长（秒），与响应头 Cache-Control 一致
     */
    private const CSS_CACHE_TTL = 86400;

    /**
     * CSS 变量定义（key => 标签），顺序即表单展示顺序
     */
    public const VARIABLE_DEFS = [
        'header_grad_a' => '头部渐变起色',
        'header_grad_b' => '头部渐变止色',
        'primary' => '主色',
        'page_bg' => '页面背景',
        'card_bg' => '卡片背景',
        'card_icon_bg' => '卡片图标背景',
        'text_primary' => '主文字颜色',
        'text_secondary' => '次要文字颜色',
        'border_color' => '边框/分隔线颜色',
        'hover_shadow' => '卡片悬停阴影',
        'header_text' => '头部文字颜色',
    ];

    /**
     * 内置风格完整变量表（默认值即蓝色系，与 nav.css :root 一致）
     *
     * @var array<string, array{name: string, variables: array<string,string>}>
     */
    public const BUILTIN_THEMES = [
        'default' => [
            'name' => '天空蓝',
            'variables' => [
                'header_grad_a' => '#1e9fff',
                'header_grad_b' => '#5fb8ff',
                'primary' => '#1e9fff',
                'page_bg' => '#f5f7fa',
                'card_bg' => '#ffffff',
                'card_icon_bg' => '#f0f7ff',
                'text_primary' => '#333333',
                'text_secondary' => '#999999',
                'border_color' => '#e6e6e6',
                'hover_shadow' => 'rgba(0, 0, 0, 0.1)',
                'header_text' => '#ffffff',
            ],
        ],
        'green' => [
            'name' => '薄荷绿',
            'variables' => [
                'header_grad_a' => '#16a085',
                'header_grad_b' => '#48c9b0',
                'primary' => '#16a085',
                'page_bg' => '#f5f7fa',
                'card_bg' => '#ffffff',
                'card_icon_bg' => '#e8f6f3',
                'text_primary' => '#333333',
                'text_secondary' => '#999999',
                'border_color' => '#e6e6e6',
                'hover_shadow' => 'rgba(22, 160, 133, 0.18)',
                'header_text' => '#ffffff',
            ],
        ],
        'purple' => [
            'name' => '优雅紫',
            'variables' => [
                'header_grad_a' => '#8e44ad',
                'header_grad_b' => '#a569bd',
                'primary' => '#8e44ad',
                'page_bg' => '#f5f7fa',
                'card_bg' => '#ffffff',
                'card_icon_bg' => '#f4ecf7',
                'text_primary' => '#333333',
                'text_secondary' => '#999999',
                'border_color' => '#e6e6e6',
                'hover_shadow' => 'rgba(142, 68, 173, 0.18)',
                'header_text' => '#ffffff',
            ],
        ],
        'orange' => [
            'name' => '暖橙',
            'variables' => [
                'header_grad_a' => '#e67e22',
                'header_grad_b' => '#f39c12',
                'primary' => '#e67e22',
                'page_bg' => '#f5f7fa',
                'card_bg' => '#ffffff',
                'card_icon_bg' => '#fdf0e6',
                'text_primary' => '#333333',
                'text_secondary' => '#999999',
                'border_color' => '#e6e6e6',
                'hover_shadow' => 'rgba(230, 126, 34, 0.18)',
                'header_text' => '#ffffff',
            ],
        ],
        'dark' => [
            'name' => '暗黑',
            'variables' => [
                'header_grad_a' => '#1a1a2e',
                'header_grad_b' => '#16213e',
                'primary' => '#4fc3f7',
                'page_bg' => '#0f0f1a',
                'card_bg' => '#1c1c2e',
                'card_icon_bg' => '#262640',
                'text_primary' => '#e0e0e0',
                'text_secondary' => '#8a8aa3',
                'border_color' => '#2c2c44',
                'hover_shadow' => 'rgba(0, 0, 0, 0.5)',
                'header_text' => '#ffffff',
            ],
        ],
    ];

    /**
     * 校验颜色值格式（hex 3/4/6/8 位或 rgba()/rgb()）
     *
     * @param  mixed $value
     * @return bool
     */
    public static function isValidColor(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $value = trim($value);

        return (bool) preg_match('/^(#[0-9a-fA-F]{3,4}|#[0-9a-fA-F]{6}|#[0-9a-fA-F]{8}|rgba?\(\s*[\d.%,\s\/-]*\s*\))$/', $value);
    }

    /**
     * 校验变量数组：键必须存在于 VARIABLE_DEFS，值必须通过颜色校验
     *
     * @param  array<mixed> $variables
     * @return bool
     */
    public static function isValidVariables(array $variables): bool
    {
        foreach ($variables as $key => $value) {
            if (!array_key_exists($key, self::VARIABLE_DEFS)) {
                return false;
            }
            if (!self::isValidColor($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 合并基础风格变量与自定义覆盖（只保留 VARIABLE_DEFS 中的键）
     *
     * @param  string              $baseTheme 基础风格标识
     * @param  array<string,mixed> $overrides 自定义覆盖值
     * @return array<string,string>
     */
    public static function mergeVariables(string $baseTheme, array $overrides = []): array
    {
        $base = self::BUILTIN_THEMES[$baseTheme]['variables'] ?? self::BUILTIN_THEMES['default']['variables'];

        $merged = $base;
        foreach ($overrides as $key => $value) {
            if (array_key_exists($key, self::VARIABLE_DEFS) && self::isValidColor($value)) {
                $merged[$key] = trim($value);
            }
        }

        return $merged;
    }

    /**
     * 构建 CSS 变量覆盖文本（:root { ... }）
     *
     * @param  string              $baseTheme 基础风格标识
     * @param  array<string,mixed> $overrides 自定义覆盖值
     * @return string
     */
    public static function buildCss(string $baseTheme, array $overrides = []): string
    {
        $merged = self::mergeVariables($baseTheme, $overrides);

        $lines = [':root {'];
        foreach ($merged as $key => $value) {
            $cssVar = '--nav-' . str_replace('_', '-', $key);
            $lines[] = "    {$cssVar}: {$value};";
        }
        $lines[] = '}';

        return implode("\n", $lines) . "\n";
    }

    /**
     * 校验 theme 配置值是否合法（内置白名单或存在的自定义风格）
     *
     * @param  mixed $theme
     * @return bool
     */
    public static function isValidTheme(mixed $theme): bool
    {
        if (!is_string($theme) || $theme === '') {
            return false;
        }

        if (in_array($theme, self::BUILTIN_KEYS, true)) {
            return true;
        }

        if (!str_starts_with($theme, self::CUSTOM_PREFIX)) {
            return false;
        }

        return NavTheme::where('theme_key', $theme)->enabled()->exists();
    }

    /**
     * 解析前台 theme 配置，返回布局所需的加载信息
     *
     * @param  mixed $theme
     * @return array{file: ?string, cssUrl: ?string}
     */
    public static function resolveTheme(mixed $theme): array
    {
        $theme = is_string($theme) ? $theme : 'default';

        if (in_array($theme, self::BUILTIN_THEME_FILES, true)) {
            return ['file' => $theme, 'cssUrl' => null];
        }

        if (str_starts_with($theme, self::CUSTOM_PREFIX)) {
            return ['file' => null, 'cssUrl' => self::customThemeUrl($theme)];
        }

        return ['file' => null, 'cssUrl' => null];
    }

    /**
     * 生成自定义风格动态 CSS 路由 URL（风格不存在/已禁用/路由未注册时返回 null）
     *
     * @param  string $key 自定义风格标识
     * @return ?string
     */
    public static function customThemeUrl(string $key): ?string
    {
        if (!str_starts_with($key, self::CUSTOM_PREFIX)) {
            return null;
        }

        $exists = Cache::remember('cmspro_nav:theme_exists:' . $key, 60, function () use ($key) {
            return NavTheme::where('theme_key', $key)->enabled()->exists();
        });

        if (!$exists || !Route::has('nav.theme.css')) {
            return null;
        }

        return route('nav.theme.css', ['key' => $key]);
    }

    /**
     * 自定义风格 CSS 内容缓存键
     *
     * @param  string $key 自定义风格标识
     * @return string
     */
    public static function cssCacheKey(string $key): string
    {
        return 'cmspro_nav:theme_css:' . $key;
    }

    /**
     * 生成唯一风格标识（custom_ + 8 位随机小写串）
     *
     * @return string
     */
    public static function generateThemeKey(): string
    {
        do {
            $key = self::CUSTOM_PREFIX . strtolower(Str::random(8));
        } while (NavTheme::where('theme_key', $key)->exists());

        return $key;
    }

    /**
     * 读取自定义风格 CSS（带缓存）
     *
     * @param  string $key 自定义风格标识
     * @return ?string 不存在或已禁用返回 null
     */
    public static function css(string $key): ?string
    {
        if (!str_starts_with($key, self::CUSTOM_PREFIX)) {
            return null;
        }

        return Cache::remember(self::cssCacheKey($key), self::CSS_CACHE_TTL, function () use ($key) {
            $theme = NavTheme::where('theme_key', $key)->enabled()->first();
            if ($theme === null) {
                return null;
            }

            return self::buildCss($theme->base_theme, $theme->variables ?? []);
        });
    }

    /**
     * 清除自定义风格 CSS 内容缓存与存在性缓存
     *
     * @param  string $key 自定义风格标识
     */
    public static function forgetCssCache(string $key): void
    {
        Cache::forget(self::cssCacheKey($key));
        Cache::forget('cmspro_nav:theme_exists:' . $key);
    }
}
