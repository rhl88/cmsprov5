<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Models\ScheduleTemplate;
use App\Apps\CmsproAppointment\Services\ScheduleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ScheduleTemplateController extends Controller
{
    protected $scheduleService;

    public function __construct(ScheduleService $scheduleService)
    {
        $this->scheduleService = $scheduleService;
    }

    public function index(Request $request)
    {
        $query = ScheduleTemplate::with('institution');

        if ($request->filled('institution_id')) {
            $query->where('institution_id', $request->input('institution_id'));
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'institution_id' => 'required|integer',
            'name' => 'required|string|max:100',
            'config' => 'required|array',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $template = ScheduleTemplate::create($data);

        return response()->json(
            ApiResponse::success($template->load('institution'), '创建成功')
        );
    }

    public function show(int $id)
    {
        $template = ScheduleTemplate::with('institution')->find($id);
        if (!$template) {
            return response()->json(ApiResponse::error(40401, '排班模板不存在'));
        }

        return response()->json(ApiResponse::success($template));
    }

    public function update(Request $request, int $id)
    {
        $template = ScheduleTemplate::find($id);
        if (!$template) {
            return response()->json(ApiResponse::error(40401, '排班模板不存在'));
        }

        $data = $request->validate([
            'institution_id' => 'required|integer',
            'name' => 'required|string|max:100',
            'config' => 'required|array',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $template->update($data);

        return response()->json(
            ApiResponse::success($template->load('institution'), '更新成功')
        );
    }

    public function destroy(int $id)
    {
        $template = ScheduleTemplate::find($id);
        if (!$template) {
            return response()->json(ApiResponse::error(40401, '排班模板不存在'));
        }

        $template->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $template = ScheduleTemplate::find($id);
        if (!$template) {
            return response()->json(ApiResponse::error(40401, '排班模板不存在'));
        }

        $template->update(['status' => $data['status']]);

        return response()->json(ApiResponse::success($template, '状态更新成功'));
    }

    public function apply(Request $request, int $id)
    {
        $data = $request->validate([
            'doctor_id' => 'required|integer',
            'department_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        return response()->json(
            $this->scheduleService->applyTemplate($id, $data)
        );
    }
}
