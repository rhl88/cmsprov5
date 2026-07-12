<?php

namespace App\Apps\Payclient\Services;

use App\Apps\Payclient\Models\PayClientApplication;
use Illuminate\Support\Facades\Crypt;

class ApplicationService
{
    public function __construct(
        private PaymentClientService $clientService,
        private ConfigService $configService,
    ) {}

    public function submitApplication(array $data): array
    {
        $result = $this->clientService->submitApplication($data);

        if (!$result['success']) {
            return $result;
        }

        $serverData = $result['data'];

        $application = PayClientApplication::create([
            'app_name' => $data['app_name'] ?? '',
            'app_description' => $data['app_description'] ?? '',
            'contact_name' => $data['contact_name'] ?? '',
            'contact_email' => $data['contact_email'] ?? '',
            'contact_phone' => $data['contact_phone'] ?? '',
            'notify_url' => $data['notify_url'] ?? '',
            'callback_url' => $data['callback_url'] ?? '',
            'apply_key' => $serverData['apply_key'] ?? '',
            'apply_secret' => $serverData['apply_secret'] ?? '',
            'status' => 0,
        ]);

        $this->configService->set('apply_key', $serverData['apply_key'] ?? '');
        $this->configService->set('apply_secret', $serverData['apply_secret'] ?? '');

        return [
            'success' => true,
            'data' => [
                'application' => $application,
                'apply_key' => $serverData['apply_key'] ?? '',
                'apply_secret' => $serverData['apply_secret'] ?? '',
            ],
            'message' => '申请已提交',
        ];
    }

    public function queryStatus(): array
    {
        $applyKey = $this->configService->get('apply_key');

        if (empty($applyKey)) {
            return [
                'success' => false,
                'data' => [],
                'message' => '未找到申请记录',
            ];
        }

        return $this->clientService->queryApplicationStatus($applyKey);
    }

    public function syncConfig(): array
    {
        $applyKey = $this->configService->get('apply_key');
        $applySecret = $this->configService->get('apply_secret');

        if (empty($applyKey) || empty($applySecret)) {
            return [
                'success' => false,
                'data' => [],
                'message' => '缺少申请凭证',
            ];
        }

        $result = $this->clientService->retrieveCredentials($applyKey, $applySecret);

        if (!$result['success']) {
            return $result;
        }

        $serverData = $result['data'];

        if (!empty($serverData['app_id'])) {
            $this->configService->set('app_id', $serverData['app_id']);
        }

        if (!empty($serverData['app_secret'])) {
            $this->configService->set('app_secret', Crypt::encryptString($serverData['app_secret']));
        }

        if (isset($serverData['fee_rate'])) {
            $this->configService->set('fee_rate', (string) $serverData['fee_rate']);
        }
        if (isset($serverData['fee_type'])) {
            $this->configService->set('fee_type', (string) $serverData['fee_type']);
        }
        if (isset($serverData['fixed_fee'])) {
            $this->configService->set('fixed_fee', (string) $serverData['fixed_fee']);
        }

        $channels = $serverData['channels'] ?? [];
        if (empty($channels)) {
            $channelsResult = $this->clientService->getEnabledChannels();
            if ($channelsResult['success'] && !empty($channelsResult['data'])) {
                $channels = $channelsResult['data'];
            }
        }

        if (!empty($channels)) {
            $this->configService->set('channels', json_encode($channels));

            $existingEnabled = $this->configService->get('enabled_channels');
            if (empty($existingEnabled)) {
                $allIds = array_map(function ($ch) {
                return $ch['id'] ?? $ch['channel_id'] ?? null;
            }, $channels);
            $allIds = array_filter($allIds);
                $this->configService->setEnabledChannelIds($allIds);
            }
        }

        $application = $this->getCurrentApplication();
        if ($application) {
            $application->update([
                'status' => $serverData['status'] ?? $application->status,
                'server_project_id' => $serverData['project_id'] ?? $application->server_project_id,
                'server_app_id' => $serverData['app_id'] ?? $application->server_app_id,
                'server_app_secret' => !empty($serverData['app_secret'])
                    ? Crypt::encryptString($serverData['app_secret'])
                    : $application->server_app_secret,
            ]);
        }

        return [
            'success' => true,
            'data' => [
                'app_id' => $serverData['app_id'] ?? '',
                'app_secret' => $serverData['app_secret'] ?? '',
                'channels' => $channels,
            ],
            'message' => '配置已同步',
        ];
    }

    public function refreshStatus(): array
    {
        $result = $this->queryStatus();

        if (!$result['success']) {
            return $result;
        }

        $serverData = $result['data'];
        $application = $this->getCurrentApplication();

        if ($application) {
            $application->update([
                'status' => $serverData['review_status'] ?? $application->status,
                'server_project_id' => $serverData['project_id'] ?? $application->server_project_id,
                'review_remark' => $serverData['review_remark'] ?? $application->review_remark,
            ]);
        }

        return $result;
    }

    public function getEnabledChannels(): array
    {
        return $this->clientService->getEnabledChannels();
    }

    public function getChannelsWithStatus(): array
    {
        return $this->configService->getChannelsWithStatus();
    }

    public function saveChannels(array $channelIds): array
    {
        $allChannels = $this->configService->getAllChannels();
        $allIds = array_map(function ($ch) {
            return $ch['id'] ?? $ch['channel_id'] ?? null;
        }, $allChannels);
        $allIds = array_filter($allIds);
        $validIds = array_values(array_intersect($channelIds, $allIds));
        $this->configService->setEnabledChannelIds($validIds);

        return ['enabled_channel_ids' => $validIds];
    }

    public function restoreCredentials(array $data): array
    {
        $applyKey = $data['apply_key'] ?? '';
        $applySecret = $data['apply_secret'] ?? '';
        $sync = $data['sync'] ?? true;

        if (empty($applyKey) || empty($applySecret)) {
            return [
                'success' => false,
                'data' => [],
                'message' => 'apply_key 和 apply_secret 不能为空',
            ];
        }

        $this->configService->set('apply_key', $applyKey);
        $this->configService->set('apply_secret', $applySecret);

        $application = PayClientApplication::where('apply_key', $applyKey)->first();

        if (!$application) {
            $application = PayClientApplication::create([
                'app_name' => '恢复的配置',
                'app_description' => '通过 apply_key/apply_secret 恢复',
                'contact_name' => '-',
                'contact_email' => '-',
                'contact_phone' => '-',
                'apply_key' => $applyKey,
                'apply_secret' => $applySecret,
                'status' => 0,
            ]);
        } else {
            $application->update([
                'apply_secret' => $applySecret,
            ]);
        }

        if ($sync) {
            $syncResult = $this->syncConfig();

            if (!$syncResult['success']) {
                return [
                    'success' => false,
                    'data' => [
                        'apply_key' => $applyKey,
                        'sync_error' => $syncResult['message'],
                    ],
                    'message' => '凭证已保存，但同步失败：' . $syncResult['message'],
                ];
            }

            return [
                'success' => true,
                'data' => $syncResult['data'],
                'message' => '凭证恢复并同步成功',
            ];
        }

        return [
            'success' => true,
            'data' => [
                'apply_key' => $applyKey,
            ],
            'message' => '凭证已保存，请手动同步配置',
        ];
    }

    public function getCurrentApplication(): ?PayClientApplication
    {
        return PayClientApplication::orderBy('id', 'desc')->first();
    }
}
