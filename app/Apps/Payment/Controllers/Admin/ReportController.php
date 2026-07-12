<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Services\ReportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function daily()
    {
        return view('payment::reports.daily');
    }

    public function channel()
    {
        return view('payment::reports.channel');
    }

    public function project()
    {
        return view('payment::reports.project');
    }

    public function dailyData(Request $request)
    {
        $request->validate([
            'start_date' => 'required|string',
            'end_date' => 'required|string',
            'project_id' => 'nullable|integer',
        ]);

        try {
            $result = app(ReportService::class)->dailySummary(
                $request->input('start_date'),
                $request->input('end_date'),
                $request->input('project_id')
            );

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function channelData(Request $request)
    {
        $request->validate([
            'start_date' => 'required|string',
            'end_date' => 'required|string',
            'project_id' => 'nullable|integer',
        ]);

        try {
            $result = app(ReportService::class)->channelAnalysis(
                $request->input('start_date'),
                $request->input('end_date'),
                $request->input('project_id')
            );

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function projectData(Request $request)
    {
        $request->validate([
            'start_date' => 'required|string',
            'end_date' => 'required|string',
        ]);

        try {
            $result = app(ReportService::class)->dailySummary(
                $request->input('start_date'),
                $request->input('end_date'),
                null
            );

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function export(Request $request)
    {
        $request->validate([
            'start_date' => 'required|string',
            'end_date' => 'required|string',
            'project_id' => 'nullable|integer',
        ]);

        try {
            $csv = app(ReportService::class)->export(
                $request->input('start_date'),
                $request->input('end_date'),
                $request->input('project_id')
            );

            $filename = 'payment_report_' . $request->input('start_date') . '_' . $request->input('end_date') . '.csv';

            return response($csv)
                ->header('Content-Type', 'text/csv; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
