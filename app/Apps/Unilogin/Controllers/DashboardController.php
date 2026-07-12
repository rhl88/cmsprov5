<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\Channel;
use App\Apps\Unilogin\Models\LoginLog;
use App\Apps\Unilogin\Models\UserSession;
use App\Apps\Unilogin\Models\AuthApp;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class DashboardController
{
    public function index()
    {
        $todayLoginCount = LoginLog::where('login_result', 1)
            ->where('create_time', '>=', now()->startOfDay())
            ->count();

        $todayFailCount = LoginLog::where('login_result', 0)
            ->where('create_time', '>=', now()->startOfDay())
            ->count();

        $activeSessionCount = UserSession::where('status', 1)
            ->where('expired_at', '>', now())
            ->count();

        $channelCount = Channel::where('status', 1)->count();

        $appCount = AuthApp::where('status', 1)->count();

        $recentLogs = LoginLog::orderBy('create_time', 'desc')
            ->limit(10)
            ->get();

        $stats = [
            'today_login_count' => $todayLoginCount,
            'today_fail_count' => $todayFailCount,
            'active_session_count' => $activeSessionCount,
            'channel_count' => $channelCount,
            'app_count' => $appCount,
            'recent_logs' => $recentLogs,
        ];

        return view('unilogin::index', compact('stats'));
    }
}
