<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayChannel;
use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Models\PayProjectApiKey;
use App\Apps\Payment\Models\PayProjectChannel;
use Illuminate\Support\Facades\DB;

class ProjectApplyService
{
    public function submitApplication(array $data): array
    {
        $applyKey = 'AK_' . date('YmdHis') . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $applySecret = 'AS_' . bin2hex(random_bytes(16));

        return DB::transaction(function () use ($data, $applyKey, $applySecret) {
            $project = PayProject::create([
                'code' => $applyKey,
                'name' => $data['app_name'],
                'description' => $data['app_description'] ?? null,
                'notify_url' => $data['notify_url'] ?? null,
                'callback_url' => $data['callback_url'] ?? null,
                'contact_name' => $data['contact_name'],
                'contact_email' => $data['contact_email'],
                'contact_phone' => $data['contact_phone'],
                'apply_key' => $applyKey,
                'apply_secret' => $applySecret,
                'review_status' => 0,
                'status' => 0,
            ]);

            $apiSecret = app(EncryptionService::class)->encryptString(bin2hex(random_bytes(16)));

            PayProjectApiKey::create([
                'project_id' => $project->id,
                'name' => '默认密钥',
                'api_key' => 'pk_' . bin2hex(random_bytes(16)),
                'api_secret' => $apiSecret,
                'status' => 0,
            ]);

            if (!empty($data['channel_ids']) && is_array($data['channel_ids'])) {
                foreach ($data['channel_ids'] as $channelId) {
                    PayProjectChannel::create([
                        'project_id' => $project->id,
                        'channel_id' => $channelId,
                        'status' => 0,
                    ]);
                }
            }

            return [
                'apply_key' => $applyKey,
                'apply_secret' => $applySecret,
                'review_status' => 0,
            ];
        });
    }

    public function queryStatus(string $applyKey): array
    {
        $project = PayProject::where('apply_key', $applyKey)->first();

        if (!$project) {
            return [
                'apply_key' => $applyKey,
                'review_status' => null,
                'review_remark' => null,
                'reviewed_at' => null,
            ];
        }

        return [
            'apply_key' => $project->apply_key,
            'review_status' => $project->review_status,
            'review_remark' => $project->review_remark,
            'reviewed_at' => $project->reviewed_at,
        ];
    }

    public function getCredentials(string $applyKey, string $applySecret): array
    {
        $project = PayProject::where('apply_key', $applyKey)->first();

        if (!$project) {
            throw new \Exception('申请记录不存在');
        }

        if ($project->apply_secret !== $applySecret) {
            throw new \Exception('申请密钥验证失败');
        }

        if ($project->review_status !== 1) {
            throw new \Exception('申请尚未通过审核');
        }

        $apiKey = PayProjectApiKey::where('project_id', $project->id)
            ->where('status', 1)
            ->first();

        if (!$apiKey) {
            throw new \Exception('项目密钥未找到');
        }

        $encryptionService = app(EncryptionService::class);

        $channels = PayProjectChannel::where('project_id', $project->id)
            ->where('status', 1)
            ->with('channel:id,code,name')
            ->get()
            ->map(function ($projectChannel) {
                return [
                    'id' => $projectChannel->channel_id,
                    'channel_id' => $projectChannel->channel_id,
                    'code' => $projectChannel->channel->code ?? '',
                    'name' => $projectChannel->channel->name ?? '',
                ];
            })
            ->values()
            ->toArray();

        return [
            'app_id' => $apiKey->api_key,
            'app_secret' => $encryptionService->decryptString($apiKey->api_secret),
            'project_name' => $project->name,
            'channels' => $channels,
            'fee_rate' => (float) $project->fee_rate,
            'fee_type' => (int) $project->fee_type,
            'fixed_fee' => (float) $project->fixed_fee,
        ];
    }

    public function approve(int $id, string $remark = ''): array
    {
        $project = PayProject::findOrFail($id);

        if ($project->review_status !== 0) {
            throw new \Exception('该申请已处理，无法重复审核');
        }

        return DB::transaction(function () use ($project, $remark) {
            $project->update([
                'review_status' => 1,
                'status' => 1,
                'review_remark' => $remark,
                'reviewed_at' => now(),
            ]);

            $apiKey = PayProjectApiKey::where('project_id', $project->id)->first();
            if ($apiKey && $apiKey->status !== 1) {
                $apiKey->update(['status' => 1]);
            }

            $this->createDefaultRoutingRules($project);

            return [
                'id' => $project->id,
                'review_status' => 1,
                'status' => 1,
            ];
        });
    }

    public function reject(int $id, string $remark = ''): array
    {
        $project = PayProject::findOrFail($id);

        if ($project->review_status !== 0) {
            throw new \Exception('该申请已处理，无法重复审核');
        }

        $project->update([
            'review_status' => 2,
            'review_remark' => $remark,
            'reviewed_at' => now(),
        ]);

        return [
            'id' => $project->id,
            'review_status' => 2,
        ];
    }

    protected function createDefaultRoutingRules(PayProject $project): void
    {
        $projectChannels = PayProjectChannel::where('project_id', $project->id)->get();

        if ($projectChannels->isEmpty()) {
            $allChannels = PayChannel::where('status', 1)->orderBy('sort')->get();

            foreach ($allChannels as $channel) {
                PayProjectChannel::firstOrCreate(
                    ['project_id' => $project->id, 'channel_id' => $channel->id],
                    ['status' => 1]
                );

                app(RoutingService::class)->createRule([
                    'project_id' => $project->id,
                    'channel_id' => $channel->id,
                    'name' => $project->name . '-默认路由(' . $channel->name . ')',
                    'priority' => 0,
                    'weight' => 100,
                    'pay_method' => null,
                    'status' => 1,
                ]);
            }

            return;
        }

        foreach ($projectChannels as $pc) {
            if ($pc->status !== 1) {
                $pc->update(['status' => 1]);
            }

            $channel = PayChannel::find($pc->channel_id);
            $channelName = $channel ? $channel->name : ('渠道' . $pc->channel_id);

            app(RoutingService::class)->createRule([
                'project_id' => $project->id,
                'channel_id' => $pc->channel_id,
                'name' => $project->name . '-默认路由(' . $channelName . ')',
                'priority' => 0,
                'weight' => 100,
                'pay_method' => null,
                'status' => 1,
            ]);
        }
    }

    public function getEnabledChannels(): array
    {
        return PayChannel::where('status', 1)
            ->orderBy('sort')
            ->get(['id', 'code', 'name', 'icon'])
            ->toArray();
    }
}
