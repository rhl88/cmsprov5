<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ClassModel;
use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetType;
use App\Apps\CmsproPetgarden\Models\ShopCategory;
use App\Apps\CmsproPetgarden\Models\ShopItem;
use App\Apps\CmsproPetgarden\Models\ShopRecord;
use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Models\Task;
use App\Apps\CmsproPetgarden\Models\TaskAssignment;
use App\Apps\CmsproPetgarden\Models\TaskCompletion;
use App\Apps\CmsproPetgarden\Models\Teacher;
use App\Apps\CmsproPetgarden\Models\PointsRecord;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class StatisticsController extends Controller
{
    /**
     * 数据概览
     */
    public function overview()
    {
        $data = [
            'teacher_count' => Teacher::where('status', 1)->count(),
            'class_count' => ClassModel::where('status', 1)->count(),
            'student_count' => Student::where('status', 1)->count(),
            'pet_count' => Pet::count(),
            'pet_type_count' => PetType::where('status', 1)->count(),
        ];

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 宠物统计
     */
    public function petStatistics()
    {
        // 按宠物类型统计
        $byType = Pet::select('type_id', DB::raw('COUNT(*) as count'))
            ->groupBy('type_id')
            ->get()
            ->map(function ($item) {
                $petType = PetType::find($item->type_id);
                return [
                    'type_id' => $item->type_id,
                    'type_name' => $petType ? $petType->name : '未知',
                    'count' => $item->count,
                ];
            });

        // 按来源统计
        $bySource = Pet::select('pet_source', DB::raw('COUNT(*) as count'))
            ->groupBy('pet_source')
            ->get()
            ->map(function ($item) {
                return [
                    'source' => $item->pet_source,
                    'source_name' => $item->pet_source === 'teacher' ? '学校宠物' : '家庭宠物',
                    'count' => $item->count,
                ];
            });

        // 等级分布
        $byLevel = Pet::select('level', DB::raw('COUNT(*) as count'))
            ->groupBy('level')
            ->orderBy('level')
            ->get();

        return response()->json(ApiResponse::success([
            'by_type' => $byType,
            'by_source' => $bySource,
            'by_level' => $byLevel,
        ]));
    }

    /**
     * 积分趋势（最近7天）
     */
    public function pointsTrend(Request $request)
    {
        $days = $request->input('days', 7);
        $days = min(30, max(1, (int) $days));

        $trend = PointsRecord::select(
                DB::raw('DATE(create_time) as date'),
                DB::raw('SUM(CASE WHEN points > 0 THEN points ELSE 0 END) as earned'),
                DB::raw('SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END) as spent'),
                DB::raw('COUNT(*) as record_count')
            )
            ->where('create_time', '>=', now()->subDays($days)->startOfDay())
            ->groupBy(DB::raw('DATE(create_time)'))
            ->orderBy('date')
            ->get();

        return response()->json(ApiResponse::success($trend));
    }

    /**
     * 商城统计
     */
    public function shopStatistics()
    {
        $totalItems = ShopItem::count();
        $availableItems = ShopItem::where('status', 'available')->count();
        $totalRecords = ShopRecord::count();
        $totalSpent = ShopRecord::sum('total_price');

        // 按分类统计商品数
        $byCategory = ShopCategory::withCount('shopItems')->get();

        // 最近7天购买趋势
        $recentTrend = ShopRecord::selectRaw('DATE(create_time) as date, COUNT(*) as count, SUM(total_price) as total')
            ->where('create_time', '>=', now()->subDays(7))
            ->groupByRaw('DATE(create_time)')
            ->orderBy('date')
            ->get();

        return response()->json(ApiResponse::success([
            'total_items' => $totalItems,
            'available_items' => $availableItems,
            'total_records' => $totalRecords,
            'total_spent' => $totalSpent,
            'by_category' => $byCategory,
            'recent_trend' => $recentTrend,
        ]));
    }

    /**
     * 任务统计
     */
    public function taskStatistics()
    {
        $totalTasks = Task::count();
        $activeTasks = Task::where('status', 1)->count();
        $totalAssignments = TaskAssignment::count();
        $totalCompletions = TaskCompletion::count();
        $pendingReviews = TaskCompletion::where('status', 'pending')->count();

        // 按状态统计完成记录
        $completionByStatus = TaskCompletion::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        return response()->json(ApiResponse::success([
            'total_tasks' => $totalTasks,
            'active_tasks' => $activeTasks,
            'total_assignments' => $totalAssignments,
            'total_completions' => $totalCompletions,
            'pending_reviews' => $pendingReviews,
            'completion_by_status' => $completionByStatus,
        ]));
    }
}
