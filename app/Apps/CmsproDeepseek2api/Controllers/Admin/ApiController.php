<?php

namespace App\Apps\CmsproDeepseek2api\Controllers\Admin;

use App\Apps\CmsproDeepseek2api\Models\Log;
use App\Apps\CmsproDeepseek2api\Models\Session;
use App\Apps\CmsproDeepseek2api\Models\Token;
use App\Apps\CmsproDeepseek2api\Services\DeepSeekService;
use App\Apps\CmsproDeepseek2api\Services\LoginManager;
use App\Apps\CmsproDeepseek2api\Services\TokenManager;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;

/**
 * DeepSeek2API 后台 API 控制器
 *
 * 提供模型列表、调用日志、配置管理、连通性测试等接口。
 * password / api_key 字段在存储时统一加密，读取时按需解密。
 */
class ApiController extends Controller
{
    /**
     * 需要加密存储的敏感字段
     */
    protected const ENCRYPTED_FIELDS = ['password', 'api_key'];

    /**
     * 配置项与默认值映射（用于初始化与回显）
     */
    protected const SETTING_KEYS = [
        'username' => '',
        'password' => '',
        'captcha_code' => '',
        'api_key' => '',
        'timeout' => '60',
        'token_expire_buffer' => '30',
        'verify_ssl' => '1',
        'python_path' => '',
    ];

    protected DeepSeekService $service;
    protected LoginManager $loginManager;
    protected TokenManager $tokenManager;

    public function __construct()
    {
        $this->service = new DeepSeekService();
        $this->loginManager = new LoginManager();
        $this->tokenManager = new TokenManager();
    }

    /**
     * 模型列表
     */
    public function models(Request $request)
    {
        try {
            $userToken = $this->service->ensureValidToken($this->loginManager, $this->tokenManager);
            $models = $this->service->getModels($userToken);

            $formatted = [];
            foreach ($models as $m) {
                $formatted[] = [
                    'id' => $m['id'] ?? $m['name'] ?? '',
                    'name' => $m['name'] ?? $m['id'] ?? '',
                    'type' => $m['type'] ?? 'chat',
                    'description' => $m['description'] ?? '',
                ];
            }

            return ApiResponse::success(['models' => $formatted]);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /**
     * 调用日志列表（分页）
     */
    public function logs(Request $request)
    {
        $query = Log::query();

        // 支持基础筛选
        if ($model = $request->get('model')) {
            $query->where('model', $model);
        }
        if ($status = $request->get('status')) {
            $query->where('status', (int) $status);
        }

        $perPage = min(max((int) $request->get('per_page', 20), 1), 100);
        $items = $query->orderBy('create_time', 'desc')->paginate($perPage);

        return ApiResponse::paginate($items);
    }

    /**
     * 删除单条日志
     */
    public function deleteLog(int $id)
    {
        $log = Log::find($id);
        if (!$log) {
            return ApiResponse::error(50002, '日志不存在');
        }
        $log->delete();
        return ApiResponse::success();
    }

    /**
     * 清空全部调用日志
     */
    public function clearLogs()
    {
        try {
            $deleted = Log::query()->delete();
            return ApiResponse::success(['deleted' => $deleted]);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, '清空失败：' . $e->getMessage());
        }
    }

    /**
     * 会话列表（分页 + 按标题搜索）
     */
    public function sessions(Request $request)
    {
        $query = Session::query();

        if ($title = trim((string) $request->get('title', ''))) {
            // 兼容 SQLite / MySQL 的 LIKE 转义
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $title);
            $query->where('title', 'like', '%' . $escaped . '%');
        }
        if ($model = trim((string) $request->get('model', ''))) {
            $query->where('model', $model);
        }
        if ($clientIp = trim((string) $request->get('client_ip', ''))) {
            $query->where('client_ip', $clientIp);
        }

        $perPage = min(max((int) $request->get('per_page', 20), 1), 100);
        $items = $query->orderBy('update_time', 'desc')->paginate($perPage);

        return ApiResponse::paginate($items);
    }

    /**
     * 删除单条会话
     *
     * 流程：先调上游 /api/v0/chat_session/delete，
     * - 上游成功 → 删除本地记录
     * - 上游失败 → 保留本地记录，返回错误信息
     */
    public function deleteSession(int $id)
    {
        $session = Session::find($id);
        if (!$session) {
            return ApiResponse::error(50002, '会话不存在');
        }

        try {
            $userToken = $this->service->ensureValidToken($this->loginManager, $this->tokenManager);
            $result = $this->service->deleteChatSession($userToken, $session->chat_session_id);

            if (!$result['success']) {
                return ApiResponse::error(50003, '上游删除失败：' . $result['message']);
            }

            $session->delete();
            return ApiResponse::success(['chat_session_id' => $session->chat_session_id]);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, '删除异常：' . $e->getMessage());
        }
    }

    /**
     * 批量删除会话
     *
     * 入参：{"ids": [1,2,3]}
     * 返回：每条会话的删除结果，便于前端展示失败明细
     */
    public function batchDeleteSessions(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_unique(array_map('intval', $request->input('ids', [])));
        $sessions = Session::whereIn('id', $ids)->get()->keyBy('id');

        $results = [];
        $userToken = null;

        foreach ($ids as $id) {
            $session = $sessions->get($id);
            if (!$session) {
                $results[] = ['id' => $id, 'success' => false, 'message' => '会话不存在'];
                continue;
            }

            try {
                $userToken ??= $this->service->ensureValidToken($this->loginManager, $this->tokenManager);
                $result = $this->service->deleteChatSession($userToken, $session->chat_session_id);

                if ($result['success']) {
                    $session->delete();
                    $results[] = ['id' => $id, 'success' => true, 'message' => '已删除'];
                } else {
                    $results[] = ['id' => $id, 'success' => false, 'message' => $result['message']];
                }
            } catch (\Throwable $e) {
                $results[] = ['id' => $id, 'success' => false, 'message' => $e->getMessage()];
            }
        }

        $successCount = count(array_filter($results, fn ($r) => !empty($r['success'])));

        return ApiResponse::success([
            'total' => count($ids),
            'success_count' => $successCount,
            'failed_count' => count($ids) - $successCount,
            'items' => $results,
        ]);
    }

    /**
     * 测试连接 — 校验账号配置与 token 是否可用
     */
    public function testConnection(Request $request)
    {
        try {
            $startTime = microtime(true);
            $userToken = $this->service->ensureValidToken($this->loginManager, $this->tokenManager);
            $models = $this->service->getModels($userToken);
            $duration = round((microtime(true) - $startTime) * 1000, 2);

            return ApiResponse::success([
                'success' => true,
                'message' => '连接成功',
                'models_count' => count($models),
                'duration_ms' => $duration,
            ]);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /**
     * 强制刷新模型列表（重新拉取远端）
     */
    public function refreshModels(Request $request)
    {
        try {
            $userToken = $this->service->ensureValidToken($this->loginManager, $this->tokenManager);
            $models = $this->service->getModels($userToken);
            return ApiResponse::success(['models' => $models]);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /**
     * 强制刷新 Token（清除旧 token 并重新登录）
     */
    public function refreshToken(Request $request)
    {
        try {
            $this->tokenManager->invalidateAll();
            $userToken = $this->tokenManager->refreshToken($this->loginManager);

            return ApiResponse::success([
                'success' => true,
                'message' => 'Token 已刷新',
                'token_preview' => substr($userToken, 0, 16) . '...',
            ]);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, $e->getMessage());
        }
    }

    /**
     * 读取配置 — 敏感字段自动解密
     */
    public function settings()
    {
        $settings = [];

        foreach (self::SETTING_KEYS as $key => $default) {
            $item = ConfigItem::where('code', 'app_cmspro_deepseek2api_' . $key)->first();
            $value = $item ? $item->value : $default;

            if (in_array($key, self::ENCRYPTED_FIELDS, true) && !empty($value)) {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    // 已是明文或解密失败，保留原值
                }
            }

            $settings[$key] = $value;
        }

        // 当前 token 状态
        $token = Token::where('is_valid', 1)
            ->orderBy('create_time', 'desc')
            ->first();

        $settings['token_status'] = $token ? [
            'account' => $token->account,
            'expires_at' => $token->expires_at ? $token->expires_at->format('Y-m-d H:i:s') : null,
            'last_used_at' => $token->last_used_at ? $token->last_used_at->format('Y-m-d H:i:s') : null,
            'is_valid' => (int) $token->is_valid,
        ] : null;

        // 代理 API 地址（供前端展示与复制）
        $settings['api_base_url'] = url('/api/deepseek/v1');

        // 今日调用统计
        $settings['today_calls'] = Log::whereDate('create_time', now()->toDateString())->count();
        $settings['today_success'] = Log::whereDate('create_time', now()->toDateString())->where('status', 1)->count();

        return ApiResponse::success($settings);
    }

    /**
     * 保存配置 — 敏感字段加密存储
     */
    public function saveSettings(Request $request)
    {
        $request->validate([
            'username' => 'nullable|string|max:200',
            'password' => 'nullable|string|max:200',
            'captcha_code' => 'nullable|string|max:50',
            'api_key' => 'nullable|string|max:500',
            'timeout' => 'nullable|integer|min:10|max:600',
            'token_expire_buffer' => 'nullable|integer|min:5|max:1440',
            'verify_ssl' => 'nullable|in:0,1',
            'python_path' => 'nullable|string|max:500',
        ]);

        $data = $request->only(array_keys(self::SETTING_KEYS));

        $group = ConfigGroup::firstOrCreate(
            ['code' => 'cmspro_deepseek2api'],
            ['name' => 'DeepSeek2API配置', 'sort' => 99]
        );

        foreach ($data as $key => $value) {
            // 空字符串保留为空（避免覆盖清空场景），非空敏感字段加密
            if (in_array($key, self::ENCRYPTED_FIELDS, true) && $value !== '' && $value !== null) {
                $value = Crypt::encryptString($value);
            }

            $type = match ($key) {
                'password', 'api_key' => 'password',
                'timeout', 'token_expire_buffer' => 'number',
                default => 'text',
            };

            ConfigItem::updateOrCreate(
                ['code' => 'app_cmspro_deepseek2api_' . $key],
                [
                    'group_id' => $group->id,
                    'value' => (string) $value,
                    'type' => $type,
                    'name' => $key,
                ]
            );
        }

        // 配置变更后，旧 token 可能失效，统一标记为无效以触发重新登录
        if (!empty($data['username']) || !empty($data['password'])) {
            $this->tokenManager->invalidateAll();
        }

        return ApiResponse::success();
    }
}
