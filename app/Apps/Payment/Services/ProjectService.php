<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayChannel;
use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Models\PayProjectApiKey;
use App\Apps\Payment\Models\PayProjectChannel;
use App\Apps\Payment\Models\PayProjectMember;
use App\Apps\Payment\Models\PayProjectRefundRule;

class ProjectService
{
    public function listProjects(array $params): array
    {
        $query = PayProject::query();

        if (!empty($params['name'])) {
            $query->where('name', 'like', "%{$params['name']}%");
        }

        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }

        if (isset($params['review_status']) && $params['review_status'] !== '') {
            $query->where('review_status', $params['review_status']);
        }

        $page = $params['page'] ?? 1;
        $pageSize = $params['page_size'] ?? 15;

        $paginator = $query->orderBy('id', 'desc')
            ->paginate($pageSize, ['*'], 'page', $page);

        return [
            'list' => $paginator->items(),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'page_size' => $paginator->perPage(),
        ];
    }

    public function createProject(array $data): PayProject
    {
        $project = PayProject::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'notify_url' => $data['notify_url'] ?? null,
            'callback_url' => $data['callback_url'] ?? null,
            'ip_whitelist' => $data['ip_whitelist'] ?? [],
            'rate_limit' => $data['rate_limit'] ?? 60,
            'status' => $data['status'] ?? 1,
            'review_status' => 1,
        ]);

        if (!empty($data['refund_rule'])) {
            PayProjectRefundRule::create(array_merge(
                ['project_id' => $project->id],
                $data['refund_rule']
            ));
        }

        if (!empty($data['creator_id'])) {
            PayProjectMember::create([
                'project_id' => $project->id,
                'admin_user_id' => $data['creator_id'],
                'role' => 'owner',
            ]);
        }

        $this->createDefaultRoutingRules($project);

        return $project;
    }

    public function updateProject(int $id, array $data): PayProject
    {
        $project = PayProject::findOrFail($id);

        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'notify_url' => $data['notify_url'] ?? null,
            'callback_url' => $data['callback_url'] ?? null,
            'ip_whitelist' => $data['ip_whitelist'] ?? null,
            'rate_limit' => $data['rate_limit'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn($value) => $value !== null);

        $project->update($updateData);

        if (isset($data['refund_rule'])) {
            PayProjectRefundRule::updateOrCreate(
                ['project_id' => $project->id],
                $data['refund_rule']
            );
        }

        return $project->fresh();
    }

    public function deleteProject(int $id): bool
    {
        $project = PayProject::findOrFail($id);

        return $project->delete();
    }

    public function generateApiKey(int $projectId, array $data): PayProjectApiKey
    {
        $apiKey = md5(uniqid((string) mt_rand(), true));
        $apiSecret = app(EncryptionService::class)->encryptString(md5(uniqid((string) mt_rand(), true)));

        return PayProjectApiKey::create([
            'project_id' => $projectId,
            'name' => $data['name'] ?? '默认密钥',
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
            'allowed_ips' => $data['allowed_ips'] ?? [],
            'expired_at' => $data['expired_at'] ?? null,
            'status' => 1,
        ]);
    }

    public function deleteApiKey(int $projectId, int $keyId): bool
    {
        $apiKey = PayProjectApiKey::where('project_id', $projectId)
            ->where('id', $keyId)
            ->firstOrFail();

        return $apiKey->delete();
    }

    protected function createDefaultRoutingRules(PayProject $project): void
    {
        $channels = PayChannel::where('status', 1)->orderBy('sort')->get();

        foreach ($channels as $channel) {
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
    }
}
