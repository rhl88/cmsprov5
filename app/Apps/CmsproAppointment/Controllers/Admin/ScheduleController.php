<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Services\ScheduleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ScheduleController extends Controller
{
    protected $service;

    public function __construct(ScheduleService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'schedule_date' => 'required|date',
            'rest_shifts' => 'nullable|array',
            'remark' => 'nullable|string|max:200',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->store($data));
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'schedule_date' => 'required|date',
            'rest_shifts' => 'nullable|array',
            'remark' => 'nullable|string|max:200',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->update($id, $data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function batchStore(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'rest_shifts' => 'nullable|array',
            'remark' => 'nullable|string|max:200',
        ]);

        return response()->json($this->service->batchStore($data));
    }

    public function reverseStore(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'schedule_date' => 'required|date',
            'rest_shifts' => 'nullable|array',
        ]);

        return response()->json($this->service->reverseStore($data));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }

    /**
     * 获取排班日历数据
     */
    public function calendar(Request $request)
    {
        $data = $request->validate([
            'institution_id' => 'nullable|integer',
            'department_id' => 'nullable|integer',
            'doctor_id' => 'nullable|integer',
            'month' => 'required|string',
        ]);

        return response()->json($this->service->getCalendarData($data));
    }

    /**
     * 批量设置出诊
     */
    public function batchWork(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'dates' => 'required|array',
            'dates.*' => 'date',
            'work_shifts' => 'required|array',
            'work_shifts.*' => 'string',
        ]);

        return response()->json($this->service->batchWork($data));
    }

    /**
     * 批量设置休息
     */
    public function batchRest(Request $request)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'dates' => 'required|array',
            'dates.*' => 'date',
            'rest_shifts' => 'required|array',
            'rest_shifts.*' => 'string',
        ]);

        return response()->json($this->service->batchRest($data));
    }
}
