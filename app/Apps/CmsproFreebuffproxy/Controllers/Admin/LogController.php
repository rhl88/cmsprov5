<?php

namespace App\Apps\CmsproFreebuffproxy\Controllers\Admin;

use App\Apps\CmsproFreebuffproxy\Models\CallLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LogController extends Controller
{
    /**
     * 日志列表页
     */
    public function index()
    {
        return view('cmspro.freebuffproxy::Admin.logs.index');
    }

    /**
     * 日志列表数据（AJAX）
     */
    public function list(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) min($request->get('per_page', 20), 100);
        $status = trim((string) $request->get('status', ''));
        $model = trim((string) $request->get('model', ''));
        $account = trim((string) $request->get('account', ''));
        $startDate = trim((string) $request->get('start_date', ''));
        $endDate = trim((string) $request->get('end_date', ''));

        $query = CallLog::leftJoin('app_cmspro_freebuffproxy_accounts as a', 'app_cmspro_freebuffproxy_logs.account_id', '=', 'a.id')
            ->select('app_cmspro_freebuffproxy_logs.*')
            ->selectRaw('a.name as account_name');

        if ($status !== '') {
            $query->where('app_cmspro_freebuffproxy_logs.status', $status);
        }
        if ($model !== '') {
            $query->where('app_cmspro_freebuffproxy_logs.model', 'like', "%{$model}%");
        }
        if ($account !== '') {
            $query->where('a.name', 'like', "%{$account}%");
        }
        if ($startDate !== '') {
            $query->where('app_cmspro_freebuffproxy_logs.create_time', '>=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $query->where('app_cmspro_freebuffproxy_logs.create_time', '<=', $endDate . ' 23:59:59');
        }

        $total = $query->count();
        $items = $query->orderBy('app_cmspro_freebuffproxy_logs.id', 'desc')
            ->forPage($page, $perPage)
            ->get();

        return response()->json([
            'code'       => 0,
            'message'    => '',
            'items'      => $items,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * 日志详情（AJAX）
     */
    public function show(int $id): JsonResponse
    {
        $log = CallLog::leftJoin('app_cmspro_freebuffproxy_accounts as a', 'app_cmspro_freebuffproxy_logs.account_id', '=', 'a.id')
            ->select('app_cmspro_freebuffproxy_logs.*')
            ->selectRaw('a.name as account_name')
            ->where('app_cmspro_freebuffproxy_logs.id', $id)
            ->first();

        if (!$log) {
            return response()->json([
                'code'    => 404,
                'success' => false,
                'message' => '日志不存在',
            ], 404);
        }

        return response()->json([
            'code' => 0,
            'data' => $log,
        ]);
    }

    /**
     * 清空全部调用日志
     */
    public function clear(): JsonResponse
    {
        try {
            $tableName = (new CallLog())->getTable();
            DB::table($tableName)->truncate();

            Log::info('[Freebuffproxy] 调用日志已清空', ['operator_ip' => request()->ip()]);

            return response()->json([
                'code'    => 0,
                'success' => true,
                'message' => '日志已清空',
            ]);
        } catch (\Throwable $e) {
            Log::error('[Freebuffproxy] 清空日志失败', ['error' => $e->getMessage()]);

            return response()->json([
                'code'    => 500,
                'success' => false,
                'message' => '清空失败：' . $e->getMessage(),
            ], 500);
        }
    }
}
