<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\LoginLog;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class LoginLogController
{
    public function index(Request $request)
    {
        $query = LoginLog::orderBy('create_time', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('login_type')) {
            $query->where('login_type', $request->input('login_type'));
        }

        if ($request->filled('login_result')) {
            $query->where('login_result', $request->input('login_result'));
        }

        if ($request->filled('ip_address')) {
            $query->where('ip_address', $request->input('ip_address'));
        }

        if ($request->filled('start_date')) {
            $query->where('create_time', '>=', $request->input('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->where('create_time', '<=', $request->input('end_date'));
        }

        $perPage = min($request->input('per_page', 15), 50);
        $paginator = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    public function stats(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(7)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $totalLogins = LoginLog::where('create_time', '>=', $startDate)
            ->where('create_time', '<=', $endDate . ' 23:59:59')
            ->count();

        $successLogins = LoginLog::where('login_result', 1)
            ->where('create_time', '>=', $startDate)
            ->where('create_time', '<=', $endDate . ' 23:59:59')
            ->count();

        $failLogins = $totalLogins - $successLogins;

        $typeStats = LoginLog::selectRaw('login_type, count(*) as count')
            ->where('create_time', '>=', $startDate)
            ->where('create_time', '<=', $endDate . ' 23:59:59')
            ->groupBy('login_type')
            ->pluck('count', 'login_type')
            ->toArray();

        $dailyStats = LoginLog::selectRaw('DATE(create_time) as date, count(*) as total, sum(login_result) as success')
            ->where('create_time', '>=', $startDate)
            ->where('create_time', '<=', $endDate . ' 23:59:59')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json(ApiResponse::success([
            'total' => $totalLogins,
            'success' => $successLogins,
            'fail' => $failLogins,
            'success_rate' => $totalLogins > 0 ? round($successLogins / $totalLogins * 100, 2) : 0,
            'type_stats' => $typeStats,
            'daily_stats' => $dailyStats,
        ]));
    }
}
