<?php

namespace App\Apps\CmsproUsercenter\Controllers\Admin;

use App\Apps\CmsproUsercenter\Services\SyncService;
use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * 配置页面
     */
    public function index()
    {
        return view('cmspro.usercenter::Admin.setting');
    }

    /**
     * 获取配置信息
     */
    public function getSetting()
    {
        $siteRole = $this->getConfigValue('site_role', 'master');

        $data = [
            'site_role' => $siteRole,
            'sync_enabled' => $this->getConfigValue('sync_enabled', '1'),
            'sync_types' => $this->getConfigValue('sync_types', 'all'),
        ];

        if ($siteRole === 'master') {
            $data['auto_approve'] = $this->getConfigValue('auto_approve', '0');
            $data['sync_on_login'] = $this->getConfigValue('sync_on_login', '1');
            $data['webhook_retry'] = $this->getConfigValue('webhook_retry', '3');
        } else {
            $data['master_url'] = $this->getConfigValue('master_url', '');
            $data['master_app_id'] = $this->getConfigValue('master_app_id', '');
            $data['master_app_secret'] = $this->getConfigValue('master_app_secret', '');
        }

        return response()->json(['code' => 0, 'data' => $data]);
    }

    /**
     * 更新配置
     */
    public function updateSetting(Request $request)
    {
        $allowedFields = [
            'site_role', 'sync_enabled', 'sync_types',
            'auto_approve', 'sync_on_login', 'webhook_retry',
            'master_url', 'master_app_id', 'master_app_secret',
        ];

        foreach ($allowedFields as $field) {
            if ($request->has($field)) {
                ConfigItem::updateOrCreate(
                    ['code' => 'app_cmspro_usercenter_' . $field],
                    ['value' => $request->input($field)]
                );
            }
        }

        return response()->json(['code' => 0, 'message' => '配置已更新，路由变更需刷新缓存']);
    }

    /**
     * 测试主站连接
     */
    public function testConnection()
    {
        $syncService = app(SyncService::class);
        $result = $syncService->testConnection();

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'],
        ]);
    }

    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_usercenter_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
