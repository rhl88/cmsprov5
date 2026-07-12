<?php

namespace App\Apps\CmsproIplocation\Controllers;

use App\Apps\CmsproIplocation\Services\IpDbUpdateService;
use App\Apps\CmsproIplocation\Services\IpLocationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class IpLocationController extends Controller
{
    public function __construct(
        protected IpLocationService $ipLocationService,
        protected IpDbUpdateService $dbUpdateService
    ) {}

    /**
     * IP查询页面
     */
    public function query()
    {
        $configured = $this->ipLocationService->isConfigured();
        return view('cmspro.iplocation::iplocation.query', compact('configured'));
    }

    /**
     * 查询记录页面
     */
    public function logs()
    {
        $configured = $this->ipLocationService->isConfigured();
        return view('cmspro.iplocation::iplocation.logs', compact('configured'));
    }

    /**
     * API：查询IP归属地
     */
    public function apiSearch(Request $request)
    {
        $request->validate([
            'ip' => 'required|string|max:45',
        ]);

        $ip = trim($request->input('ip'));

        // 验证IP格式
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return response()->json([
                'code' => 400,
                'message' => 'IP地址格式无效',
            ], 400);
        }

        if (!$this->ipLocationService->isConfigured()) {
            return response()->json([
                'code' => 1001,
                'message' => 'IP库未配置，请在设置中填写数据库密钥',
            ], 403);
        }

        $adminUser = auth('admin')->user();
        $result = $this->ipLocationService->searchWithLog(
            $ip,
            'admin',
            $adminUser ? $adminUser->id : null
        );

        return response()->json([
            'code' => 0,
            'message' => '查询成功',
            'data' => $result,
        ]);
    }

    /**
     * API：查询记录列表
     */
    public function apiLogList(Request $request)
    {
        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 15);
        $keyword = trim($request->input('keyword', ''));

        $query = \App\Apps\CmsproIplocation\Models\IpLocationLog::query()
            ->when($keyword, function ($q) use ($keyword) {
                $q->where(function ($q) use ($keyword) {
                    $q->where('ip', 'like', "%{$keyword}%")
                      ->orWhere('province', 'like', "%{$keyword}%")
                      ->orWhere('city', 'like', "%{$keyword}%")
                      ->orWhere('isp', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('create_time', 'desc');

        $total = $query->count();
        $list = $query->offset(($page - 1) * $limit)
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
     * API：删除查询记录
     */
    public function apiLogDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json([
                'code' => 400,
                'message' => '请选择要删除的记录',
            ], 400);
        }

        \App\Apps\CmsproIplocation\Models\IpLocationLog::whereIn('id', $ids)->delete();

        return response()->json([
            'code' => 0,
            'message' => '删除成功',
        ]);
    }

    /**
     * API：清空查询记录
     */
    public function apiLogClear()
    {
        \App\Apps\CmsproIplocation\Models\IpLocationLog::truncate();

        return response()->json([
            'code' => 0,
            'message' => '清空成功',
        ]);
    }

    /**
     * API：检查配置状态
     */
    public function apiCheckConfig()
    {
        return response()->json([
            'code' => 0,
            'data' => [
                'configured' => $this->ipLocationService->isConfigured(),
                'ipv4_db_exists' => file_exists($this->ipLocationService->getIpv4DbPath()),
                'ipv6_db_exists' => file_exists($this->ipLocationService->getIpv6DbPath()),
            ],
        ]);
    }

    /**
     * IP库管理页面
     */
    public function database()
    {
        $status = $this->dbUpdateService->getDbStatus();
        return view('cmspro.iplocation::iplocation.database', compact('status'));
    }

    /**
     * API：获取IP库状态
     */
    public function apiDbStatus()
    {
        return response()->json([
            'code' => 0,
            'data' => $this->dbUpdateService->getDbStatus(),
        ]);
    }

    /**
     * API：上传ZIP压缩包更新IP库
     */
    public function apiDbUpload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:102400',
        ]);

        $result = $this->dbUpdateService->updateByUpload($request->file('file'));

        return response()->json([
            'code' => $result['success'] ? 0 : 1002,
            'message' => $result['message'],
        ]);
    }

    /**
     * API：通过URL下载ZIP压缩包更新IP库
     */
    public function apiDbDownload(Request $request)
    {
        $request->validate([
            'url' => 'required|url|max:500',
        ]);

        $result = $this->dbUpdateService->updateByUrl($request->input('url'));

        return response()->json([
            'code' => $result['success'] ? 0 : 1003,
            'message' => $result['message'],
        ]);
    }

    /**
     * API：删除IP库文件
     */
    public function apiDbDelete(Request $request)
    {
        $request->validate([
            'db_type' => 'required|string|in:v4,v6',
        ]);

        $result = $this->dbUpdateService->deleteDb($request->input('db_type'));

        return response()->json([
            'code' => $result['success'] ? 0 : 1004,
            'message' => $result['message'],
        ]);
    }
}
