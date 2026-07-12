<?php

namespace App\Apps\CmsproDiandian\Services;

use App\Apps\CmsproDiandian\Models\GameUser;
use App\Apps\CmsproDiandian\Models\GameState;
use App\Apps\CmsproDiandian\Models\StarState;

class GameStateService
{
    /**
     * 同步用户游戏状态
     */
    public function syncState(GameUser $user, array $data): GameState
    {
        $state = GameState::where('user_id', $user->id)->first();

        if (!$state) {
            $state = GameState::create([
                'user_id' => $user->id,
                'score' => 0,
                'star' => 0,
                'max_level' => 1,
                'auto_speed' => 1,
                'luck_time' => 0,
                'audio' => 1,
                'vibrate' => 1,
                'status' => 1,
            ]);
        }

        // 仅更新允许同步的字段，做合法范围校验
        if (array_key_exists('score', $data)) {
            $state->score = max(0, (int) $data['score']);
        }
        if (array_key_exists('star', $data)) {
            $state->star = max(0, (int) $data['star']);
        }
        if (array_key_exists('max_level', $data)) {
            $state->max_level = max(1, (int) $data['max_level']);
        }
        if (array_key_exists('auto_speed', $data)) {
            $state->auto_speed = max(1, (int) $data['auto_speed']);
        }
        if (array_key_exists('luck_time', $data)) {
            $state->luck_time = (int) $data['luck_time'] ? 1 : 0;
        }
        if (array_key_exists('audio', $data)) {
            $state->audio = (int) $data['audio'] ? 1 : 0;
        }
        if (array_key_exists('vibrate', $data)) {
            $state->vibrate = (int) $data['vibrate'] ? 1 : 0;
        }

        $state->last_sync_time = now()->format('Y-m-d H:i:s');
        $state->save();

        return $state;
    }

    /**
     * 获取用户星球状态
     */
    public function getStarState(GameUser $user): ?StarState
    {
        return StarState::where('user_id', $user->id)->first();
    }

    /**
     * 同步用户星球状态
     */
    public function syncStarState(GameUser $user, string $starData): StarState
    {
        $state = StarState::where('user_id', $user->id)->first();

        if (!$state) {
            $state = StarState::create([
                'user_id' => $user->id,
                'star_data' => $starData,
                'status' => 1,
            ]);
        } else {
            $state->star_data = $starData;
            $state->save();
        }

        return $state;
    }

    /**
     * 获取排行榜
     */
    public function getRanking(string $type = 'level', int $limit = 10): array
    {
        $query = GameUser::select([
                'app_cmspro_diandian_users.id',
                'app_cmspro_diandian_users.username',
                'app_cmspro_diandian_game_state.score',
                'app_cmspro_diandian_game_state.star',
                'app_cmspro_diandian_game_state.max_level',
            ])
            ->join(
                'app_cmspro_diandian_game_state',
                'app_cmspro_diandian_users.id',
                '=',
                'app_cmspro_diandian_game_state.user_id'
            )
            ->where('app_cmspro_diandian_users.status', 1);

        if ($type === 'score') {
            $query->orderBy('app_cmspro_diandian_game_state.score', 'desc')
                  ->orderBy('app_cmspro_diandian_game_state.max_level', 'desc');
        } else {
            $query->orderBy('app_cmspro_diandian_game_state.max_level', 'desc')
                  ->orderBy('app_cmspro_diandian_game_state.score', 'desc');
        }

        return $query->limit($limit)->get()->toArray();
    }
}
