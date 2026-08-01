<?php

namespace App\Apps\CmsproNav\Controllers\Admin;

use App\Apps\CmsproNav\Models\NavTheme;
use App\Apps\CmsproNav\Services\SettingService;
use App\Apps\CmsproNav\Services\ThemeService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * 导航风格后台控制器
 *
 * 提供风格管理页、自定义风格增删改、风格应用接口。
 * 路由前缀：/admin/cmspro/nav/themes
 */
class ThemeController extends Controller
{
    /**
     * 风格管理页
     *
     * 内置 5 风格（只读）+ 自定义风格列表 + 当前启用标识。
     *
     * @return View
     */
    public function index(): View
    {
        $currentTheme = (string) app(SettingService::class)->get('theme', 'default');

        $builtin = [];
        foreach (ThemeService::BUILTIN_THEMES as $key => $theme) {
            $builtin[] = [
                'key' => $key,
                'name' => $theme['name'],
                'type' => 'builtin',
                'variables' => $theme['variables'],
            ];
        }

        $custom = NavTheme::enabled()->orderBy('id', 'desc')->get()->map(function (NavTheme $theme) {
            return [
                'id' => $theme->id,
                'key' => $theme->theme_key,
                'name' => $theme->name,
                'base_theme' => $theme->base_theme,
                'type' => 'custom',
                'variables' => $theme->variables ?? [],
            ];
        })->all();

        return view('nav::Admin.themes.index', [
            'builtinThemes' => $builtin,
            'customThemes' => $custom,
            'currentTheme' => $currentTheme,
        ]);
    }

    /**
     * 风格表单页（新建/编辑共用，iframe 弹窗）
     *
     * @param Request $request
     * @return View
     */
    public function form(Request $request): View
    {
        $id = $request->input('id');
        $theme = !empty($id) ? NavTheme::find($id) : null;

        // 编辑模式锁定基础风格；新建模式默认继承 default
        $baseTheme = $theme->base_theme ?? 'default';
        // 编辑模式合并基础风格与覆盖值回填，确保表单变量完整（覆盖值可能只含部分键）
        $variables = $theme !== null
            ? ThemeService::mergeVariables($baseTheme, $theme->variables ?? [])
            : ThemeService::BUILTIN_THEMES[$baseTheme]['variables'];

        return view('nav::Admin.themes.form', [
            'theme' => $theme,
            'baseTheme' => $baseTheme,
            'variables' => $variables,
            'variableDefs' => ThemeService::VARIABLE_DEFS,
            'builtinThemes' => ThemeService::BUILTIN_THEMES,
        ]);
    }

    /**
     * 获取基础风格默认变量（表单切换基础风格时回填）
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function baseVariables(Request $request): JsonResponse
    {
        $base = (string) $request->string('base', 'default');
        if (!isset(ThemeService::BUILTIN_THEMES[$base])) {
            return response()->json(ApiResponse::error(422, '基础风格不存在'));
        }

        return response()->json(ApiResponse::success(ThemeService::BUILTIN_THEMES[$base]['variables']));
    }

    /**
     * 创建自定义风格
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'base_theme' => 'required|string|in:' . implode(',', ThemeService::BUILTIN_KEYS),
            'variables' => 'required|array',
        ]);

        if (!ThemeService::isValidVariables($validated['variables'])) {
            return response()->json(ApiResponse::error(422, '颜色变量格式不正确'));
        }

        $theme = NavTheme::create([
            'name' => trim($validated['name']),
            'theme_key' => ThemeService::generateThemeKey(),
            'base_theme' => $validated['base_theme'],
            'variables' => $validated['variables'],
            'status' => 1,
        ]);

        return response()->json(ApiResponse::success($theme->toArray(), '创建成功'));
    }

    /**
     * 更新自定义风格
     *
     * @param Request $request
     * @param mixed   $id 风格ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function update(Request $request, $id): JsonResponse
    {
        $theme = NavTheme::find($id);
        if ($theme === null) {
            return response()->json(ApiResponse::error(404, '风格不存在'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'variables' => 'required|array',
        ]);

        if (!ThemeService::isValidVariables($validated['variables'])) {
            return response()->json(ApiResponse::error(422, '颜色变量格式不正确'));
        }

        $theme->update([
            'name' => trim($validated['name']),
            'variables' => $validated['variables'],
        ]);

        // 变量变更后清除 CSS 缓存，确保前台实时生效
        ThemeService::forgetCssCache($theme->theme_key);

        return response()->json(ApiResponse::success($theme->toArray(), '更新成功'));
    }

    /**
     * 删除自定义风格（软删除）
     *
     * 若当前启用的是该风格，则自动回退为 default，避免前台 404。
     *
     * @param mixed $id 风格ID（路由参数为字符串）
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        $theme = NavTheme::find($id);
        if ($theme === null) {
            return response()->json(ApiResponse::error(404, '风格不存在'));
        }

        $theme->update(['status' => 0]);
        ThemeService::forgetCssCache($theme->theme_key);

        // 若当前启用的是该风格，回退默认
        if (app(SettingService::class)->get('theme') === $theme->theme_key) {
            $this->saveThemeConfig('default');
        }

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 应用风格（内置或自定义）
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function apply(Request $request): JsonResponse
    {
        $theme = $request->input('theme');

        if (!ThemeService::isValidTheme($theme)) {
            return response()->json(ApiResponse::error(422, '风格不存在或已禁用'));
        }

        $this->saveThemeConfig($theme);

        return response()->json(ApiResponse::success(null, '应用成功'));
    }

    /**
     * 写入 theme 配置并清除设置缓存
     *
     * @param string $theme 风格标识
     */
    protected function saveThemeConfig(string $theme): void
    {
        // 配置组兜底：theme 为运行时隐式配置项，不依赖 manifest 同步
        $group = ConfigGroup::firstOrCreate(
            ['code' => 'app_cmspro_nav_nav'],
            ['name' => '导航设置', 'app_id' => 'cmspro.nav', 'sort' => 0, 'status' => 1]
        );

        ConfigItem::updateOrCreate(
            ['code' => 'app_cmspro_nav_theme'],
            [
                'group_id' => $group->id,
                'name' => '导航风格',
                'type' => 'select',
                'value' => $theme,
                'sort' => 99,
                'status' => 1,
            ]
        );

        app(SettingService::class)->clearCache();
    }
}
