<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Models\Ability;
use App\Apps\CmsproAiproxy\Models\Channel;

class AbilityService
{
    /**
     * 同步渠道的能力记录到 abilities 表
     * 解析 channel.models × channel.group_name 笛卡尔积
     */
    public function syncChannelAbilities(Channel $channel): void
    {
        // 先删除旧记录
        Ability::where('channel_id', $channel->id)->delete();

        $models = $channel->models ?? [];
        if (empty($models)) {
            return;
        }

        $groupName = $channel->group_name ?? 'default';
        $tag = $channel->tag;
        $priority = $channel->priority ?? 0;
        $weight = $channel->weight ?? 0;
        $enabled = $channel->status == 1;

        $abilities = [];
        foreach ($models as $modelItem) {
            $modelName = $modelItem['name'] ?? '';
            if (empty($modelName)) {
                continue;
            }

            $abilities[] = [
                'group_name' => $groupName,
                'model' => $modelName,
                'channel_id' => $channel->id,
                'enabled' => $enabled,
                'priority' => $priority,
                'weight' => $weight,
                'tag' => $tag,
            ];
        }

        if (!empty($abilities)) {
            Ability::insert($abilities);
        }
    }

    /**
     * 删除渠道的所有能力记录
     */
    public function deleteChannelAbilities(Channel $channel): void
    {
        Ability::where('channel_id', $channel->id)->delete();
    }

    /**
     * 根据分组+模型获取不同优先级列表(降序)
     */
    public function getDistinctPriorities(string $group, string $model): array
    {
        return Ability::where('group_name', $group)
            ->where('model', $model)
            ->where('enabled', 1)
            ->whereHas('channel', function ($q) {
                $q->where('status', 1);
            })
            ->orderBy('priority', 'desc')
            ->pluck('priority')
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * 根据分组+模型获取优先级层级上的所有能力记录
     */
    protected function getAbilitiesByPriority(string $group, string $model, int $priority)
    {
        return Ability::where('group_name', $group)
            ->where('model', $model)
            ->where('enabled', 1)
            ->where('priority', $priority)
            ->whereHas('channel', function ($q) {
                $q->where('status', 1);
            })
            ->with('channel')
            ->orderBy('weight', 'desc')
            ->get();
    }

    /**
     * 根据分组+模型获取最优渠道（加权随机选择）
     *
     * @param string $group 分组名
     * @param string $model 模型名
     * @param int    $retry 重试次数(0=最高优先级, 1=次高, ...)
     * @return Channel|null
     */
    public function getChannel(string $group, string $model, int $retry = 0): ?Channel
    {
        $priorities = $this->getDistinctPriorities($group, $model);
        if (empty($priorities)) {
            return null;
        }

        // retry 索引对应的优先级层级
        $idx = min($retry, count($priorities) - 1);
        $targetPriority = $priorities[$idx];

        $abilities = $this->getAbilitiesByPriority($group, $model, $targetPriority);
        if ($abilities->isEmpty()) {
            return null;
        }

        // 加权随机选择: weight + 10 使权重为0也有基本概率
        $weightSum = $abilities->sum(fn($a) => $a->weight + 10);
        if ($weightSum <= 0) {
            return $abilities->first()->channel;
        }

        $random = mt_rand(0, $weightSum - 1);
        foreach ($abilities as $ability) {
            $random -= ($ability->weight + 10);
            if ($random <= 0) {
                return $ability->channel;
            }
        }

        return $abilities->last()->channel;
    }

    /**
     * 修复/重建所有渠道的能力记录
     * @return array [successCount, failCount]
     */
    public function fixAbilities(): array
    {
        Ability::truncate();

        $channels = Channel::all();
        $success = 0;
        $fail = 0;

        foreach ($channels as $channel) {
            try {
                $this->syncChannelAbilities($channel);
                $success++;
            } catch (\Throwable $e) {
                $fail++;
            }
        }

        return [$success, $fail];
    }

    /**
     * 更新渠道状态对应的 Ability enabled 状态
     */
    public function updateAbilityStatus(int $channelId, bool $enabled): void
    {
        Ability::where('channel_id', $channelId)
            ->update(['enabled' => $enabled]);
    }
}
