<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\Proxy;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 代理管理控制器
 */
class ProxyController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.proxies.index');
    }

    /**
     * 代理列表
     */
    public function list(Request $request)
    {
        $query = Proxy::query();

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }
        if ($request->input('status') !== null && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }
        if ($request->input('is_alive') !== null && $request->input('is_alive') !== '') {
            $query->where('is_alive', $request->input('is_alive'));
        }
        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('host', 'like', "%{$keyword}%");
            });
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('sort')->orderBy('id', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'count' => $total,
            'data' => $list,
        ]);
    }

    /**
     * 新增代理
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'type' => 'required|integer|in:1,2,3,4',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|max:255',
            'status' => 'integer|in:0,1',
            'sort' => 'nullable|integer',
            'remark' => 'nullable|string|max:500',
        ]);

        $data['name'] = $data['name'] ?? ($this->getTypeName($data['type']) . '代理');
        $data['status'] = $data['status'] ?? 1;
        $data['username'] = $data['username'] ?? '';
        $data['password'] = $data['password'] ?? '';
        $data['remark'] = $data['remark'] ?? '';

        Proxy::create($data);

        return response()->json(['code' => 0, 'message' => '添加成功']);
    }

    /**
     * 查看代理详情
     */
    public function show($id)
    {
        $proxy = Proxy::find($id);
        if (!$proxy) {
            return response()->json(['code' => 404, 'message' => '代理不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $proxy]);
    }

    /**
     * 更新代理
     */
    public function update(Request $request, $id)
    {
        $proxy = Proxy::find($id);
        if (!$proxy) {
            return response()->json(['code' => 404, 'message' => '代理不存在'], 404);
        }

        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'type' => 'required|integer|in:1,2,3,4',
            'host' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string|max:255',
            'status' => 'integer|in:0,1',
            'sort' => 'nullable|integer',
            'remark' => 'nullable|string|max:500',
        ]);

        $data['username'] = $data['username'] ?? '';
        $data['password'] = $data['password'] ?? '';
        $data['remark'] = $data['remark'] ?? '';

        $proxy->update($data);

        return response()->json(['code' => 0, 'message' => '更新成功']);
    }

    /**
     * 删除代理
     */
    public function destroy($id)
    {
        $proxy = Proxy::find($id);
        if (!$proxy) {
            return response()->json(['code' => 404, 'message' => '代理不存在'], 404);
        }

        $proxy->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 批量删除代理
     */
    public function batchDestroy(Request $request)
    {
        $ids = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ])['ids'];

        $count = Proxy::destroy($ids);

        return response()->json(['code' => 0, 'message' => "成功删除 {$count} 条代理"]);
    }

    /**
     * 批量导入代理
     */
    public function import(Request $request)
    {
        $data = $request->validate([
            'content' => 'required|string',
            'type' => 'required|integer|in:1,2,3,4',
        ]);

        $lines = array_filter(array_map('trim', explode("\n", $data['content'])));
        $count = 0;

        foreach ($lines as $line) {
            // 支持格式：host:port 或 host:port:user:pass 或 user:pass@host:port
            $host = '';
            $port = 0;
            $username = '';
            $password = '';

            if (strpos($line, '@') !== false) {
                // user:pass@host:port
                $parts = explode('@', $line, 2);
                $auth = explode(':', $parts[0], 2);
                $username = $auth[0] ?? '';
                $password = $auth[1] ?? '';
                $addr = explode(':', $parts[1], 2);
                $host = $addr[0] ?? '';
                $port = (int)($addr[1] ?? 0);
            } else {
                $parts = explode(':', $line);
                $host = $parts[0] ?? '';
                $port = (int)($parts[1] ?? 0);
                if (isset($parts[2])) {
                    $username = $parts[2];
                }
                if (isset($parts[3])) {
                    $password = $parts[3];
                }
            }

            if (empty($host) || $port <= 0) {
                continue;
            }

            // 去重检查
            $exists = Proxy::where('host', $host)->where('port', $port)->exists();
            if ($exists) {
                continue;
            }

            Proxy::create([
                'name' => $this->getTypeName($data['type']) . '代理',
                'type' => $data['type'],
                'host' => $host,
                'port' => $port,
                'username' => $username,
                'password' => $password,
                'status' => 1,
            ]);
            $count++;
        }

        return response()->json([
            'code' => 0,
            'message' => "导入完成，成功导入 {$count} 条代理",
            'data' => ['count' => $count],
        ]);
    }

    /**
     * 检测代理可用性
     */
    public function check($id)
    {
        $proxy = Proxy::find($id);
        if (!$proxy) {
            return response()->json(['code' => 404, 'message' => '代理不存在'], 404);
        }

        $startMs = intval(microtime(true) * 1000);
        $alive = false;
        $errorMsg = '';

        try {
            $proxyUrl = $proxy->getProxyUrl();
            $response = \Illuminate\Support\Facades\Http::withOptions([
                'proxy' => $proxyUrl,
                'verify' => false,
                'timeout' => 10,
            ])->get('https://httpbin.org/ip');

            $alive = $response->successful();
        } catch (\Exception $e) {
            $errorMsg = $e->getMessage();
        }

        $responseMs = intval(microtime(true) * 1000) - $startMs;

        $proxy->last_checked_at = now();
        if ($alive) {
            $proxy->is_alive = 1;
            $proxy->fail_count = 0;
            $proxy->avg_response_ms = $proxy->avg_response_ms > 0
                ? intval(($proxy->avg_response_ms * 0.5) + ($responseMs * 0.5))
                : $responseMs;
        } else {
            $proxy->is_alive = 0;
            $proxy->fail_count += 1;
        }
        $proxy->save();

        return response()->json([
            'code' => 0,
            'message' => $alive ? "代理可用，响应时间 {$responseMs}ms" : '代理不可用：' . $errorMsg,
            'data' => [
                'alive' => $alive,
                'response_ms' => $responseMs,
                'error' => $errorMsg,
            ],
        ]);
    }

    /**
     * 获取待检测代理ID列表（前端逐个调用单个检测接口）
     */
    public function batchCheck()
    {
        $ids = Proxy::where('status', 1)->pluck('id');

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $ids,
        ]);
    }

    /**
     * 获取代理设置
     */
    public function getSettings()
    {
        $settings = [];
        $codes = ['proxy_enabled', 'proxy_mode'];
        foreach ($codes as $code) {
            $fullCode = 'app_cmspro_aistock_' . $code;
            $settings[$code] = \Illuminate\Support\Facades\DB::table('config_items')
                ->where('code', $fullCode)->value('value') ?? '';
        }
        // 默认值
        $settings['proxy_enabled'] = $settings['proxy_enabled'] ?: '0';
        $settings['proxy_mode'] = $settings['proxy_mode'] ?: 'round_robin';

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $settings]);
    }

    /**
     * 保存代理设置
     */
    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'proxy_enabled' => 'required|in:0,1',
            'proxy_mode' => 'required|in:random,round_robin',
        ]);

        foreach ($data as $code => $value) {
            $fullCode = 'app_cmspro_aistock_' . $code;
            \Illuminate\Support\Facades\DB::table('config_items')->updateOrInsert(
                ['code' => $fullCode],
                ['value' => $value, 'update_time' => now()]
            );
        }

        return response()->json(['code' => 0, 'message' => '保存成功']);
    }

    private function getTypeName(int $type): string
    {
        return match ($type) {
            1 => 'HTTP',
            2 => 'HTTPS',
            3 => 'SOCKS5',
            4 => 'SOCKS4',
            default => '未知',
        };
    }
}
