<?php

use App\Http\Controllers\Admin\ThemeSettingController;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 新增后台界面主题设置配置项
 *
 * - 创建 code=theme 的配置分组（后台界面专用设置，页面无开关入口，仅由后台设置面板读写）
 * - 写入 Pear Admin 设置面板对应项：菜单风格/顶栏风格/主题颜色/更多设置
 * - 设置值保存到系统（数据库），浏览器端不再保留这些键的记录
 * - 默认值引用 ThemeSettingController::DEFAULTS，与按管理员隔离的兜底默认保持单一来源
 */
return new class extends Migration
{
    /** 主题设置项名称（code => 名称，默认值统一取 ThemeSettingController::DEFAULTS） */
    private const THEME_NAMES = [
        'theme_menu' => '菜单风格',
        'theme_header' => '顶栏风格',
        'theme_color' => '主题颜色',
        'theme_banner' => '通栏布局',
        'theme_footer' => '开启页脚',
        'theme_control' => '菜单分割',
        'theme_multi_tab' => '多选项卡',
        'theme_dark' => '夜间模式',
    ];

    public function up(): void
    {
        $groupId = ConfigGroup::where('code', 'theme')->value('id');
        if (! $groupId) {
            $groupId = ConfigGroup::create([
                'name' => '界面主题',
                'code' => 'theme',
                'sort' => 99,
                'status' => 1,
            ])->id;
        }

        foreach (self::THEME_NAMES as $code => $name) {
            ConfigItem::updateOrCreate(
                ['code' => $code],
                [
                    'group_id' => $groupId,
                    'name' => $name,
                    'value' => ThemeSettingController::DEFAULTS[$code],
                    'type' => 'text',
                    'options' => null,
                    'tips' => null,
                    'sort' => 0,
                    'status' => 1,
                ]
            );
        }
    }

    public function down(): void
    {
        // 先删设置项，再删分组
        ConfigItem::whereIn('code', array_keys(self::THEME_NAMES))->delete();

        $groupId = ConfigGroup::where('code', 'theme')->value('id');
        if ($groupId) {
            // 分组下还有其他配置项时不删分组，避免误删
            $remain = DB::table('config_items')->where('group_id', $groupId)->count();
            if ($remain === 0) {
                DB::table('config_groups')->where('id', $groupId)->delete();
            }
        }
    }
};
