<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Appointment;
use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\Institution;
use Illuminate\Support\Facades\DB;

class StatisticsService
{
    /**
     * 总览统计
     *
     * 返回总机构数、总医生数、总预约数、今日预约数、今日到诊数、到诊率
     *
     * @return array
     */
    public function getOverview(): array
    {
        $totalInstitutions = Institution::where('status', 1)->count();
        $totalDoctors = Doctor::where('status', 1)->count();
        $totalAppointments = Appointment::count();

        $today = now()->format('Y-m-d');
        $todayAppointments = Appointment::where('appointment_date', $today)->count();
        $todayArrived = Appointment::where('appointment_date', $today)
            ->whereIn('status', [
                Appointment::STATUS_ARRIVED,
                Appointment::STATUS_CONSULTING,
                Appointment::STATUS_COMPLETED,
            ])
            ->count();

        $todayConfirmed = Appointment::where('appointment_date', $today)
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED, Appointment::STATUS_EXPIRED])
            ->count();

        $arrivalRate = $todayConfirmed > 0
            ? round($todayArrived / $todayConfirmed * 100, 2)
            : 0;

        return [
            'total_institutions' => $totalInstitutions,
            'total_doctors' => $totalDoctors,
            'total_appointments' => $totalAppointments,
            'today_appointments' => $todayAppointments,
            'today_arrived' => $todayArrived,
            'arrival_rate' => $arrivalRate,
        ];
    }

    /**
     * 预约统计
     *
     * 按日期范围统计各状态数量、到诊率、确认率
     *
     * @param string $startDate 开始日期 Y-m-d
     * @param string $endDate 结束日期 Y-m-d
     * @return array
     */
    public function getAppointmentStats(string $startDate, string $endDate): array
    {
        $baseQuery = Appointment::whereBetween('appointment_date', [$startDate, $endDate]);

        // 各状态数量
        $statusStats = (clone $baseQuery)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->map(fn($item) => $item->count)
            ->toArray();

        $total = array_sum($statusStats);

        // 有效预约（排除取消和过期）
        $validTotal = $total
            - ($statusStats[Appointment::STATUS_CANCELLED] ?? 0)
            - ($statusStats[Appointment::STATUS_EXPIRED] ?? 0);

        // 到诊数（已到诊 + 就诊中 + 已完成）
        $arrivedCount = ($statusStats[Appointment::STATUS_ARRIVED] ?? 0)
            + ($statusStats[Appointment::STATUS_CONSULTING] ?? 0)
            + ($statusStats[Appointment::STATUS_COMPLETED] ?? 0);

        // 确认数（已确认 + 已到诊 + 就诊中 + 已完成）
        $confirmedCount = ($statusStats[Appointment::STATUS_CONFIRMED] ?? 0)
            + $arrivedCount;

        $arrivalRate = $validTotal > 0 ? round($arrivedCount / $validTotal * 100, 2) : 0;
        $confirmedRate = $total > 0 ? round($confirmedCount / $total * 100, 2) : 0;

        // 每日趋势
        $dailyTrend = (clone $baseQuery)
            ->select(
                DB::raw('DATE(appointment_date) as date'),
                DB::raw('count(*) as total'),
                DB::raw('SUM(CASE WHEN status IN (2,3,4) THEN 1 ELSE 0 END) as arrived'),
                DB::raw('SUM(CASE WHEN status = 7 THEN 1 ELSE 0 END) as cancelled'),
            )
            ->groupBy(DB::raw('DATE(appointment_date)'))
            ->orderBy('date')
            ->get()
            ->toArray();

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total' => $total,
            'status_distribution' => $statusStats,
            'valid_total' => $validTotal,
            'arrived_count' => $arrivedCount,
            'confirmed_count' => $confirmedCount,
            'arrival_rate' => $arrivalRate,
            'confirmed_rate' => $confirmedRate,
            'daily_trend' => $dailyTrend,
        ];
    }

    /**
     * 机构统计
     *
     * 各机构预约量排名、到诊率对比
     *
     * @param string $startDate 开始日期 Y-m-d
     * @param string $endDate 结束日期 Y-m-d
     * @return array
     */
    public function getInstitutionStats(string $startDate, string $endDate): array
    {
        $stats = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->select(
                'institution_id',
                DB::raw('count(*) as total'),
                DB::raw('SUM(CASE WHEN status NOT IN (5,7) THEN 1 ELSE 0 END) as valid_count'),
                DB::raw('SUM(CASE WHEN status IN (2,3,4) THEN 1 ELSE 0 END) as arrived_count'),
            )
            ->groupBy('institution_id')
            ->orderByDesc('total')
            ->get();

        $institutionIds = $stats->pluck('institution_id')->toArray();
        $institutions = Institution::whereIn('id', $institutionIds)
            ->get()
            ->keyBy('id');

        $list = $stats->map(function ($item, $index) use ($institutions) {
            $arrivalRate = $item->valid_count > 0
                ? round($item->arrived_count / $item->valid_count * 100, 2)
                : 0;

            return [
                'rank' => $index + 1,
                'institution_id' => $item->institution_id,
                'institution_name' => $institutions[$item->institution_id]->name ?? '未知',
                'total' => $item->total,
                'valid_count' => $item->valid_count,
                'arrived_count' => $item->arrived_count,
                'arrival_rate' => $arrivalRate,
            ];
        })->values()->toArray();

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'list' => $list,
        ];
    }

    /**
     * 医生统计
     *
     * 医生预约量排名、名医预约占比
     *
     * @param string $startDate 开始日期 Y-m-d
     * @param string $endDate 结束日期 Y-m-d
     * @param int $limit 返回条数
     * @return array
     */
    public function getDoctorStats(string $startDate, string $endDate, int $limit = 20): array
    {
        $stats = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->select(
                'doctor_id',
                DB::raw('count(*) as total'),
                DB::raw('SUM(CASE WHEN status NOT IN (5,7) THEN 1 ELSE 0 END) as valid_count'),
                DB::raw('SUM(CASE WHEN status IN (2,3,4) THEN 1 ELSE 0 END) as arrived_count'),
            )
            ->groupBy('doctor_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $doctorIds = $stats->pluck('doctor_id')->toArray();
        $doctors = Doctor::with('institution')->whereIn('id', $doctorIds)
            ->get()
            ->keyBy('id');

        $list = $stats->map(function ($item, $index) use ($doctors) {
            $doctor = $doctors[$item->doctor_id] ?? null;
            $arrivalRate = $item->valid_count > 0
                ? round($item->arrived_count / $item->valid_count * 100, 2)
                : 0;

            return [
                'rank' => $index + 1,
                'doctor_id' => $item->doctor_id,
                'doctor_name' => $doctor?->name ?? '未知',
                'institution_name' => $doctor?->institution?->name ?? '',
                'is_expert' => $doctor?->is_expert ?? 0,
                'title' => $doctor?->title ?? '',
                'total' => $item->total,
                'valid_count' => $item->valid_count,
                'arrived_count' => $item->arrived_count,
                'arrival_rate' => $arrivalRate,
            ];
        })->values()->toArray();

        // 名医预约占比
        $expertTotal = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->whereHas('doctor', function ($q) {
                $q->where('is_expert', 1);
            })
            ->count();

        $grandTotal = Appointment::whereBetween('appointment_date', [$startDate, $endDate])->count();
        $expertRate = $grandTotal > 0 ? round($expertTotal / $grandTotal * 100, 2) : 0;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'expert_total' => $expertTotal,
            'expert_rate' => $expertRate,
            'list' => $list,
        ];
    }

    /**
     * 渠道分析
     *
     * 按周期统计本周期vs上周期各渠道预约数、环比变化
     *
     * @param string $period 周期类型：week/month/quarter/halfYear/year
     * @return array
     */
    public function getChannelStats(string $period): array
    {
        $dateRange = $this->getPeriodDateRange($period);
        $previousRange = $this->getPreviousPeriodDateRange($period);

        // 本周期各渠道统计
        $currentStats = Appointment::whereBetween('appointment_date', $dateRange)
            ->select('channel', DB::raw('count(*) as count'))
            ->groupBy('channel')
            ->get()
            ->keyBy('channel')
            ->map(fn($item) => $item->count)
            ->toArray();

        // 上周期各渠道统计
        $previousStats = Appointment::whereBetween('appointment_date', $previousRange)
            ->select('channel', DB::raw('count(*) as count'))
            ->groupBy('channel')
            ->get()
            ->keyBy('channel')
            ->map(fn($item) => $item->count)
            ->toArray();

        // 合并所有渠道
        $allChannels = array_unique(array_merge(array_keys($currentStats), array_keys($previousStats)));

        $channels = [];
        foreach ($allChannels as $channel) {
            $current = $currentStats[$channel] ?? 0;
            $previous = $previousStats[$channel] ?? 0;
            $change = $this->calcChangeRate($current, $previous);

            $channels[] = [
                'channel' => $channel,
                'channel_name' => $this->getChannelName($channel),
                'current_count' => $current,
                'previous_count' => $previous,
                'change_rate' => $change,
            ];
        }

        // 按本周期数量降序
        usort($channels, fn($a, $b) => $b['current_count'] <=> $a['current_count']);

        $currentTotal = array_sum($currentStats);
        $previousTotal = array_sum($previousStats);
        $totalChange = $this->calcChangeRate($currentTotal, $previousTotal);

        return [
            'period' => $period,
            'current_start' => $dateRange[0],
            'current_end' => $dateRange[1],
            'previous_start' => $previousRange[0],
            'previous_end' => $previousRange[1],
            'current_total' => $currentTotal,
            'previous_total' => $previousTotal,
            'total_change_rate' => $totalChange,
            'channels' => $channels,
        ];
    }

    /**
     * 收入统计
     *
     * 开启支付时：总收入、各机构收入、退款统计
     *
     * @param string $startDate 开始日期 Y-m-d
     * @param string $endDate 结束日期 Y-m-d
     * @return array
     */
    public function getRevenueStats(string $startDate, string $endDate): array
    {
        $paymentService = app(PaymentService::class);
        $paymentEnabled = $paymentService->isPaymentEnabled();

        if (!$paymentEnabled) {
            return [
                'payment_enabled' => false,
                'message' => '在线支付未开启',
            ];
        }

        // 总收入（已支付）
        $totalRevenue = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->where('pay_status', Appointment::PAY_STATUS_PAID)
            ->sum('consultation_fee');

        // 退款统计
        $totalRefund = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->where('pay_status', Appointment::PAY_STATUS_REFUNDED)
            ->sum('consultation_fee');

        $refundCount = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->where('pay_status', Appointment::PAY_STATUS_REFUNDED)
            ->count();

        // 各机构收入
        $institutionRevenue = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->where('pay_status', Appointment::PAY_STATUS_PAID)
            ->select('institution_id', DB::raw('SUM(consultation_fee) as revenue'), DB::raw('count(*) as count'))
            ->groupBy('institution_id')
            ->orderByDesc('revenue')
            ->get();

        $institutionIds = $institutionRevenue->pluck('institution_id')->toArray();
        $institutions = Institution::whereIn('id', $institutionIds)->get()->keyBy('id');

        $institutionList = $institutionRevenue->map(function ($item) use ($institutions) {
            return [
                'institution_id' => $item->institution_id,
                'institution_name' => $institutions[$item->institution_id]->name ?? '未知',
                'revenue' => round($item->revenue, 2),
                'count' => $item->count,
            ];
        })->values()->toArray();

        // 每日收入趋势
        $dailyRevenue = Appointment::whereBetween('appointment_date', [$startDate, $endDate])
            ->where('pay_status', Appointment::PAY_STATUS_PAID)
            ->select(
                DB::raw('DATE(appointment_date) as date'),
                DB::raw('SUM(consultation_fee) as revenue'),
                DB::raw('count(*) as count'),
            )
            ->groupBy(DB::raw('DATE(appointment_date)'))
            ->orderBy('date')
            ->get()
            ->toArray();

        return [
            'payment_enabled' => true,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_revenue' => round($totalRevenue, 2),
            'total_refund' => round($totalRefund, 2),
            'refund_count' => $refundCount,
            'net_revenue' => round($totalRevenue - $totalRefund, 2),
            'institution_list' => $institutionList,
            'daily_revenue' => $dailyRevenue,
        ];
    }

    /**
     * 根据周期类型获取日期范围
     */
    private function getPeriodDateRange(string $period): array
    {
        return match ($period) {
            'week' => [
                now()->startOfWeek()->format('Y-m-d'),
                now()->endOfWeek()->format('Y-m-d'),
            ],
            'month' => [
                now()->startOfMonth()->format('Y-m-d'),
                now()->endOfMonth()->format('Y-m-d'),
            ],
            'quarter' => [
                now()->startOfQuarter()->format('Y-m-d'),
                now()->endOfQuarter()->format('Y-m-d'),
            ],
            'halfYear' => $this->getHalfYearRange(),
            'year' => [
                now()->startOfYear()->format('Y-m-d'),
                now()->endOfYear()->format('Y-m-d'),
            ],
            default => [
                now()->startOfMonth()->format('Y-m-d'),
                now()->endOfMonth()->format('Y-m-d'),
            ],
        };
    }

    /**
     * 获取上一周期日期范围
     */
    private function getPreviousPeriodDateRange(string $period): array
    {
        return match ($period) {
            'week' => [
                now()->subWeek()->startOfWeek()->format('Y-m-d'),
                now()->subWeek()->endOfWeek()->format('Y-m-d'),
            ],
            'month' => [
                now()->subMonth()->startOfMonth()->format('Y-m-d'),
                now()->subMonth()->endOfMonth()->format('Y-m-d'),
            ],
            'quarter' => [
                now()->subQuarter()->startOfQuarter()->format('Y-m-d'),
                now()->subQuarter()->endOfQuarter()->format('Y-m-d'),
            ],
            'halfYear' => $this->getPreviousHalfYearRange(),
            'year' => [
                now()->subYear()->startOfYear()->format('Y-m-d'),
                now()->subYear()->endOfYear()->format('Y-m-d'),
            ],
            default => [
                now()->subMonth()->startOfMonth()->format('Y-m-d'),
                now()->subMonth()->endOfMonth()->format('Y-m-d'),
            ],
        };
    }

    /**
     * 获取半年日期范围
     */
    private function getHalfYearRange(): array
    {
        $month = now()->month;
        if ($month <= 6) {
            return [
                now()->startOfYear()->format('Y-m-d'),
                now()->startOfYear()->addMonths(6)->subDay()->format('Y-m-d'),
            ];
        }

        return [
            now()->startOfYear()->addMonths(6)->format('Y-m-d'),
            now()->endOfYear()->format('Y-m-d'),
        ];
    }

    /**
     * 获取上一半年日期范围
     */
    private function getPreviousHalfYearRange(): array
    {
        $month = now()->month;
        if ($month <= 6) {
            // 上半年 → 去年下半年
            return [
                now()->subYear()->startOfYear()->addMonths(6)->format('Y-m-d'),
                now()->subYear()->endOfYear()->format('Y-m-d'),
            ];
        }

        // 下半年 → 今年上半年
        return [
            now()->startOfYear()->format('Y-m-d'),
            now()->startOfYear()->addMonths(6)->subDay()->format('Y-m-d'),
        ];
    }

    /**
     * 计算环比变化率
     */
    private function calcChangeRate(float $current, float $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round(($current - $previous) / $previous * 100, 2);
    }

    /**
     * 获取渠道中文名称
     */
    private function getChannelName(string $channel): string
    {
        return match ($channel) {
            'h5' => 'H5页面',
            'wechat' => '微信公众号',
            'mini_program' => '微信小程序',
            'alipay' => '支付宝',
            'app' => 'APP',
            'pc' => 'PC网页',
            default => $channel,
        };
    }
}
