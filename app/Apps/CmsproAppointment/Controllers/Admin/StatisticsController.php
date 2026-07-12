<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Services\ImportService;
use App\Apps\CmsproAppointment\Services\StatisticsService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatisticsController extends Controller
{
    public function __construct(
        private StatisticsService $statisticsService,
        private ImportService $importService,
    ) {}

    /**
     * 总览数据
     */
    public function overview(Request $request)
    {
        $startDate = $request->start_date ?? now()->subDays(30)->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $overview = $this->statisticsService->getOverview();
        $appointmentStats = $this->statisticsService->getAppointmentStats($startDate, $endDate);

        // 合并数据：前端需要 total/status_distribution/daily_trend/institution_ranking/doctor_ranking
        $data = array_merge($overview, [
            'total' => $appointmentStats['total'],
            'status_distribution' => $appointmentStats['status_distribution'],
            'daily_trend' => $appointmentStats['daily_trend'],
            'institution_ranking' => $this->statisticsService->getInstitutionStats($startDate, $endDate)['list'],
            'doctor_ranking' => $this->statisticsService->getDoctorStats($startDate, $endDate, 10)['list'],
        ]);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 预约统计
     */
    public function appointment(Request $request)
    {
        $startDate = $request->start_date ?? now()->subDays(30)->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $data = $this->statisticsService->getAppointmentStats($startDate, $endDate);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 机构统计
     */
    public function institution(Request $request)
    {
        $startDate = $request->start_date ?? now()->subDays(30)->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $data = $this->statisticsService->getInstitutionStats($startDate, $endDate);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 医生统计
     */
    public function doctor(Request $request)
    {
        $startDate = $request->start_date ?? now()->subDays(30)->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');
        $limit = intval($request->limit ?? 20);

        $data = $this->statisticsService->getDoctorStats($startDate, $endDate, $limit);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 渠道分析
     */
    public function channel(Request $request)
    {
        $period = $request->period ?? 'month';
        $allowedPeriods = ['week', 'month', 'quarter', 'halfYear', 'year'];

        if (!in_array($period, $allowedPeriods)) {
            return response()->json(ApiResponse::error(40001, '无效的周期参数，支持：week/month/quarter/halfYear/year'));
        }

        $data = $this->statisticsService->getChannelStats($period);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 收入统计
     */
    public function revenue(Request $request)
    {
        $startDate = $request->start_date ?? now()->subDays(30)->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $data = $this->statisticsService->getRevenueStats($startDate, $endDate);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 导入机构
     */
    public function importInstitutions(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $result = $this->importService->importInstitutions($request->file('file'));

        if (!$result['success']) {
            return response()->json(ApiResponse::error(40001, $result['message']));
        }

        return response()->json(ApiResponse::success($result['data'], $result['message']));
    }

    /**
     * 导入医生
     */
    public function importDoctors(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $result = $this->importService->importDoctors($request->file('file'));

        if (!$result['success']) {
            return response()->json(ApiResponse::error(40001, $result['message']));
        }

        return response()->json(ApiResponse::success($result['data'], $result['message']));
    }

    /**
     * 导入科室
     */
    public function importDepartments(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        $result = $this->importService->importDepartments($request->file('file'));

        if (!$result['success']) {
            return response()->json(ApiResponse::error(40001, $result['message']));
        }

        return response()->json(ApiResponse::success($result['data'], $result['message']));
    }

    /**
     * 下载机构导入模板
     */
    public function downloadInstitutionTemplate(): StreamedResponse
    {
        $path = $this->importService->downloadInstitutionTemplate();

        return response()->download($path, '机构导入模板.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    /**
     * 下载医生导入模板
     */
    public function downloadDoctorTemplate(): StreamedResponse
    {
        $path = $this->importService->downloadDoctorTemplate();

        return response()->download($path, '医生导入模板.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }
}
