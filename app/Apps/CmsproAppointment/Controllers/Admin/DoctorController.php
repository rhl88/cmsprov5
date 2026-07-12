<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Services\DoctorService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DoctorController extends Controller
{
    protected $service;

    public function __construct(DoctorService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function all()
    {
        return response()->json(
            ApiResponse::success($this->service->getAll())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institution_id' => 'required|integer',
            'name' => 'required|string|max:30',
            'code' => 'nullable|string|max:30',
            'avatar' => 'nullable|string|max:200',
            'gender' => 'nullable|integer|in:0,1,2',
            'title' => 'nullable|string|max:30',
            'is_expert' => 'nullable|integer|in:0,1',
            'specialty' => 'nullable|string|max:200',
            'introduction' => 'nullable|string',
            'is_featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'integer',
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
            'institution_id' => 'required|integer',
            'name' => 'required|string|max:30',
            'code' => 'nullable|string|max:30',
            'avatar' => 'nullable|string|max:200',
            'gender' => 'nullable|integer|in:0,1,2',
            'title' => 'nullable|string|max:30',
            'is_expert' => 'nullable|integer|in:0,1',
            'specialty' => 'nullable|string|max:200',
            'introduction' => 'nullable|string',
            'is_featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'integer',
        ]);

        return response()->json($this->service->update($id, $data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }

    public function syncDepartments(Request $request, int $id)
    {
        $data = $request->validate([
            'department_ids' => 'required|array',
            'department_ids.*' => 'integer',
        ]);

        return response()->json($this->service->syncDepartments($id, $data['department_ids']));
    }

    /**
     * 获取医生出诊设置
     */
    public function consultationSettings(int $id)
    {
        return response()->json($this->service->getConsultationSettings($id));
    }

    /**
     * 更新医生出诊设置
     */
    public function updateConsultationSettings(Request $request, int $id)
    {
        $data = $request->validate([
            'is_suspended' => 'nullable|integer|in:0,1',
            'suspend_reason' => 'nullable|string|max:255',
            'suspend_start_date' => 'nullable|date',
            'suspend_end_date' => 'nullable|date',
            'settings' => 'nullable|array',
            'settings.*.id' => 'required|integer',
            'settings.*.consultation_fee' => 'nullable|numeric',
            'settings.*.consultation_days' => 'nullable|array',
            'settings.*.consultation_hours' => 'nullable|array',
            'settings.*.status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->updateConsultationSettings($id, $data));
    }
}
