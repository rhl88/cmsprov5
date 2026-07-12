<?php

namespace App\Apps\Onlinepay\Controllers\Admin;

use App\Apps\Onlinepay\Models\DailyStat;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function daily()
    {
        return view('onlinepay::Admin.reports.daily');
    }

    public function dailyData(Request $request)
    {
        $query = DailyStat::query();

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('stat_date', [$request->start_date, $request->end_date]);
        } else {
            $query->where('stat_date', '>=', now()->subDays(30)->toDateString());
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }

        $stats = $query->orderBy('stat_date', 'desc')->paginate($request->input('limit', 15));

        return response()->json(['code' => 0, 'count' => $stats->total(), 'data' => $stats->items()]);
    }
}
