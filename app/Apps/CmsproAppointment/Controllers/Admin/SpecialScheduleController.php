<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Models\SpecialSchedule;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SpecialScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = SpecialSchedule::with(['doctor.institution', 'department']);

        if ($request->filled('institution_id')) {
            $query->whereHas('doctor', function ($q) use ($request) {
                $q->where('institution_id', $request->institution_id);
            });
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('schedule_date')) {
            $query->where('schedule_date', $request->schedule_date);
        }

        if ($request->filled('schedule_date_start')) {
            $query->where('schedule_date', '>=', $request->schedule_date_start);
        }

        if ($request->filled('schedule_date_end')) {
            $query->where('schedule_date', '<=', $request->schedule_date_end);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $query->orderBy('schedule_date', 'desc')->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'schedule_date' => 'required|date',
            'time_slots' => 'nullable|array',
            'time_slots.*.start_time' => 'required_with:time_slots|string',
            'time_slots.*.end_time' => 'required_with:time_slots|string',
            'time_slots.*.max_appointments' => 'required_with:time_slots|integer|min:1',
            'type' => 'required|integer|in:1,2,3',
            'remark' => 'nullable|string|max:200',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $specialSchedule = SpecialSchedule::create($data);

        return response()->json(
            ApiResponse::success($specialSchedule->load(['doctor.institution', 'department']), '创建成功')
        );
    }

    public function show(int $id)
    {
        $specialSchedule = SpecialSchedule::with(['doctor.institution', 'department'])->find($id);
        if (!$specialSchedule) {
            return response()->json(ApiResponse::error(40401, '特殊排班记录不存在'));
        }

        return response()->json(ApiResponse::success($specialSchedule));
    }

    public function update(Request $request, int $id)
    {
        $specialSchedule = SpecialSchedule::find($id);
        if (!$specialSchedule) {
            return response()->json(ApiResponse::error(40401, '特殊排班记录不存在'));
        }

        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'schedule_date' => 'required|date',
            'time_slots' => 'nullable|array',
            'time_slots.*.start_time' => 'required_with:time_slots|string',
            'time_slots.*.end_time' => 'required_with:time_slots|string',
            'time_slots.*.max_appointments' => 'required_with:time_slots|integer|min:1',
            'type' => 'required|integer|in:1,2,3',
            'remark' => 'nullable|string|max:200',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $specialSchedule->update($data);

        return response()->json(
            ApiResponse::success($specialSchedule->load(['doctor.institution', 'department']), '更新成功')
        );
    }

    public function destroy(int $id)
    {
        $specialSchedule = SpecialSchedule::find($id);
        if (!$specialSchedule) {
            return response()->json(ApiResponse::error(40401, '特殊排班记录不存在'));
        }

        $specialSchedule->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $specialSchedule = SpecialSchedule::find($id);
        if (!$specialSchedule) {
            return response()->json(ApiResponse::error(40401, '特殊排班记录不存在'));
        }

        $specialSchedule->update(['status' => $data['status']]);

        return response()->json(ApiResponse::success($specialSchedule, '状态更新成功'));
    }
}
