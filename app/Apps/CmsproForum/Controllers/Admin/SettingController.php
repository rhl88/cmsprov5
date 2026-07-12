<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    /**
     * 论坛配置项 code 前缀
     */
    private const CONFIG_PREFIX = 'app_cmspro_forum_';

    /**
     * 允许通过后台更新的配置项白名单，防止任意配置被篡改
     */
    private const ALLOWED_KEYS = [
        'access_mode', 'access_domain', 'access_path',
        'topic_review', 'reply_review',
        'topics_per_page', 'replies_per_page',
        'home_topics_per_page', 'sub_replies_per_page',
        'flood_interval', 'flood_max_per_hour',
        'allow_reward', 'points_enabled', 'banned_words',
        'forum_title', 'forum_description', 'forum_keywords',
    ];

    /**
     * 返回论坛设置页面，传入当前配置值
     */
    public function index()
    {
        $configKeys = [
            'access_mode', 'access_domain', 'access_path',
            'topic_review', 'reply_review',
            'topics_per_page', 'replies_per_page',
            'home_topics_per_page', 'sub_replies_per_page',
            'flood_interval', 'flood_max_per_hour',
            'allow_reward', 'points_enabled', 'banned_words',
            'forum_title', 'forum_description', 'forum_keywords',
        ];

        $configs = [];
        foreach ($configKeys as $key) {
            $item = ConfigItem::where('code', self::CONFIG_PREFIX . $key)->first();
            $configs[$key] = $item ? $item->value : config('apps.cmspro.forum.' . $key, '');
        }

        return view('cmspro.forum::Admin.settings.index', compact('configs'));
    }

    /**
     * 获取论坛设置（API 版本，返回 JSON）
     */
    public function getSettings()
    {
        $configKeys = [
            'access_mode', 'access_domain', 'access_path',
            'topic_review', 'reply_review',
            'topics_per_page', 'replies_per_page',
            'home_topics_per_page', 'sub_replies_per_page',
            'flood_interval', 'flood_max_per_hour',
            'allow_reward', 'points_enabled', 'banned_words',
            'forum_title', 'forum_description', 'forum_keywords',
        ];

        $configs = [];
        foreach ($configKeys as $key) {
            $item = ConfigItem::where('code', self::CONFIG_PREFIX . $key)->first();
            $configs[$key] = $item ? $item->value : config('apps.cmspro.forum.' . $key, '');
        }

        return response()->json(['code' => 0, 'msg' => '', 'data' => $configs]);
    }

    /**
     * 更新论坛配置值，仅接受白名单内的配置项，清除路由和配置缓存
     */
    public function update(Request $request)
    {
        $data = $request->only(self::ALLOWED_KEYS);

        foreach ($data as $key => $value) {
            $code = self::CONFIG_PREFIX . $key;
            ConfigItem::updateOrCreate(
                ['code' => $code],
                [
                    'value' => $value,
                    'group_id' => 0,
                    'name' => $key,
                    'type' => 'text',
                    'status' => 1,
                ]
            );
            // 清除对应配置的缓存，确保下次读取获取最新值
            Cache::forget("forum:config:{$key}");
        }

        Artisan::call('route:clear');
        Artisan::call('config:clear');

        return response()->json(['code' => 0, 'msg' => '配置更新成功', 'data' => null]);
    }
}
