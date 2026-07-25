<?php

namespace App\Apps\CmsproRabbitmath\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    public function index()
    {
        return view('rabbitmath::Admin.settings.index');
    }

    public function list()
    {
        $settings = DB::table('config_items')
            ->where('code', 'like', 'app_cmspro_rabbitmath_%')
            ->get()
            ->mapWithKeys(function ($item) {
                $key = str_replace('app_cmspro_rabbitmath_', '', $item->code);
                return [$key => $item->value];
            })
            ->toArray();

        return response()->json(ApiResponse::success($settings));
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'settings' => 'required|array',
        ]);

        // initial_weight 范围校验 + max_weight 联动（max_weight = initial_weight + 2100）
        if (isset($data['settings']['initial_weight'])) {
            $initialWeight = (int) $data['settings']['initial_weight'];
            if ($initialWeight < 50 || $initialWeight > 500) {
                return response()->json(ApiResponse::error('初始体重需在 50~500g 之间'));
            }
            $data['settings']['max_weight'] = (string) ($initialWeight + \App\Apps\CmsproRabbitmath\Models\GameUser::TOTAL_WEIGHT_GAIN);
        }

        // daily_feeding_target 范围校验 + daily_standard_rounds 联动
        // daily_standard_rounds = daily_feeding_target × fragments_per_food
        $feedingTarget = isset($data['settings']['daily_feeding_target'])
            ? (int) $data['settings']['daily_feeding_target']
            : (int) (DB::table('config_items')->where('code', 'app_cmspro_rabbitmath_daily_feeding_target')->value('value') ?? 10);
        $fragmentsPerFood = isset($data['settings']['fragments_per_food'])
            ? (int) $data['settings']['fragments_per_food']
            : (int) (DB::table('config_items')->where('code', 'app_cmspro_rabbitmath_fragments_per_food')->value('value') ?? 5);

        if (isset($data['settings']['daily_feeding_target'])) {
            if ($feedingTarget < 1 || $feedingTarget > 50) {
                return response()->json(ApiResponse::error('每日喂食目标需在 1~50 之间'));
            }
        }
        if (isset($data['settings']['fragments_per_food'])) {
            if ($fragmentsPerFood < 2 || $fragmentsPerFood > 20) {
                return response()->json(ApiResponse::error('碎片合成食物数需在 2~20 之间'));
            }
        }
        // 自动联动：每日标准轮次 = 每日喂食目标 × 碎片合成数
        $data['settings']['daily_standard_rounds'] = (string) ($feedingTarget * $fragmentsPerFood);

        // 预加载所有该应用的配置组，用于映射 group_id
        $groups = DB::table('config_groups')
            ->where('code', 'like', 'app_cmspro_rabbitmath_%')
            ->pluck('id', 'code');

        // 映射每个配置键到对应的配置组 code（与 manifest.json 的 config_groups 同步）
        $keyGroupMap = [
            // game_settings 组
            'daily_feeding_target' => 'app_cmspro_rabbitmath_game_settings',
            'target_bonus_fragment_multiplier' => 'app_cmspro_rabbitmath_game_settings',
            'daily_standard_rounds' => 'app_cmspro_rabbitmath_game_settings',
            'fragments_per_food' => 'app_cmspro_rabbitmath_game_settings',
            'questions_per_round' => 'app_cmspro_rabbitmath_game_settings',
            'remedy_limit_per_day' => 'app_cmspro_rabbitmath_game_settings',
            'consecutive_for_upgrade' => 'app_cmspro_rabbitmath_game_settings',
            'stuck_days_threshold' => 'app_cmspro_rabbitmath_game_settings',
            'initial_time_limit' => 'app_cmspro_rabbitmath_game_settings',
            'min_time_limit' => 'app_cmspro_rabbitmath_game_settings',
            'fatigue_per_round' => 'app_cmspro_rabbitmath_game_settings',
            'daily_rounds_limit' => 'app_cmspro_rabbitmath_game_settings',
            'min_seconds_per_question' => 'app_cmspro_rabbitmath_game_settings',
            // rabbit_settings 组
            'initial_weight' => 'app_cmspro_rabbitmath_rabbit_settings',
            'max_weight' => 'app_cmspro_rabbitmath_rabbit_settings',
            // checkin_settings 组
            'checkin_food_drop_rate' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck7d_frag' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck7d_food' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck30d_frag' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck30d_food' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck60d_frag' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck60d_food' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck100d_frag' => 'app_cmspro_rabbitmath_checkin_settings',
            'ck100d_food' => 'app_cmspro_rabbitmath_checkin_settings',
            // pet_status_settings 组
            'decay_rate_hunger' => 'app_cmspro_rabbitmath_pet_status_settings',
            'decay_rate_mood' => 'app_cmspro_rabbitmath_pet_status_settings',
            'decay_rate_cleanliness' => 'app_cmspro_rabbitmath_pet_status_settings',
            'decay_rate_fatigue' => 'app_cmspro_rabbitmath_pet_status_settings',
            'feed_hunger_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_pet_mood_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_pet_cooldown' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_hug_mood_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_hug_fatigue_reduce' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_hug_cooldown' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_bath_clean_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_bath_cooldown' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_kiss_mood_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_kiss_cooldown' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_stroke_mood_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_lift_mood_gain' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_lift_fatigue_reduce' => 'app_cmspro_rabbitmath_pet_status_settings',
            'interact_lift_cooldown' => 'app_cmspro_rabbitmath_pet_status_settings',
            'mood_sad_threshold' => 'app_cmspro_rabbitmath_pet_status_settings',
            'cleanliness_dirty_threshold' => 'app_cmspro_rabbitmath_pet_status_settings',
            'fatigue_block_threshold' => 'app_cmspro_rabbitmath_pet_status_settings',
            'mood_low_fragment_penalty' => 'app_cmspro_rabbitmath_pet_status_settings',
            // access_settings 组
            'access_mode' => 'app_cmspro_rabbitmath_access_settings',
            'access_domain' => 'app_cmspro_rabbitmath_access_settings',
            'access_path' => 'app_cmspro_rabbitmath_access_settings',
            // sound_settings 组
            'sound_enabled' => 'app_cmspro_rabbitmath_sound_settings',
            'sound_correct_url' => 'app_cmspro_rabbitmath_sound_settings',
            'sound_wrong_url' => 'app_cmspro_rabbitmath_sound_settings',
            'sound_timeout_url' => 'app_cmspro_rabbitmath_sound_settings',
            'sound_pass_url' => 'app_cmspro_rabbitmath_sound_settings',
            'sound_milestone_url' => 'app_cmspro_rabbitmath_sound_settings',
            'sound_upgrade_url' => 'app_cmspro_rabbitmath_sound_settings',
        ];

        foreach ($data['settings'] as $key => $value) {
            $code = 'app_cmspro_rabbitmath_' . $key;
            $groupCode = $keyGroupMap[$key] ?? null;
            $groupId = $groupCode ? ($groups[$groupCode] ?? 0) : 0;

            $exists = DB::table('config_items')->where('code', $code)->exists();
            if ($exists) {
                DB::table('config_items')->where('code', $code)->update([
                    'value' => $value,
                    'update_time' => now(),
                ]);
            } else {
                DB::table('config_items')->insert([
                    'code' => $code,
                    'name' => $key,
                    'value' => $value,
                    'group_id' => $groupId,
                    'type' => 'text',
                    'status' => 1,
                    'sort' => 0,
                    'create_time' => now(),
                    'update_time' => now(),
                ]);
            }
        }

        // 清除应用配置缓存，确保前台立即生效
        foreach ($data['settings'] as $key => $value) {
            Cache::forget("rabbitmath:config:{$key}");
        }

        return response()->json(ApiResponse::success(null, '设置更新成功'));
    }
}
