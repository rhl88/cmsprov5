<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Software;
use App\Apps\Boxcode\Models\Developer;
use App\Apps\Boxcode\Models\Report;
use App\Apps\Boxcode\Models\DownloadLog;
use App\Apps\Boxcode\Models\Category;
use Illuminate\Support\Facades\DB;

class StatsService
{
    public function getOverview(): array
    {
        $totalSoftware = Software::where('status', 'approved')->count();
        $pendingReview = Software::where('status', 'pending')->count();
        $pendingReports = Report::where('status', 'pending')->count();
        $totalDownloads = DownloadLog::count();
        $totalDevelopers = Developer::where('status', 'approved')->count();
        $totalCategories = Category::count();
        $openSourceCount = Software::where('status', 'approved')->where('has_source_code', 1)->count();

        $platformBreakdown = Software::where('status', 'approved')
            ->selectRaw('platform, COUNT(*) as count')
            ->groupBy('platform')
            ->pluck('count', 'platform')
            ->toArray();

        $recentSoftware = Software::with(['category', 'developer'])
            ->where('status', 'approved')
            ->orderBy('create_time', 'desc')
            ->limit(10)
            ->get();

        return [
            'code' => 0,
            'msg' => 'success',
            'data' => [
                'total_software' => $totalSoftware,
                'pending_review' => $pendingReview,
                'pending_reports' => $pendingReports,
                'total_downloads' => $totalDownloads,
                'total_developers' => $totalDevelopers,
                'total_categories' => $totalCategories,
                'open_source_count' => $openSourceCount,
                'platform_breakdown' => $platformBreakdown,
                'recent_software' => $recentSoftware,
            ],
        ];
    }
}
