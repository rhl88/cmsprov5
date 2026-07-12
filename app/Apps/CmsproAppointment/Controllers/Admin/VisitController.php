<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Models\AppointmentVisit;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|integer',
        ]);

        $visits = AppointmentVisit::where('appointment_id', $request->appointment_id)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json(ApiResponse::success($visits));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'appointment_id' => 'required|integer',
            'content' => 'required|string|max:500',
            'result' => 'required|integer|in:1,2,3',
            'next_visit_time' => 'nullable|date',
        ]);

        $data['visitor_id'] = auth()->id();

        if (!empty($data['next_visit_time'])) {
            $data['next_visit_time'] = \Carbon\Carbon::parse($data['next_visit_time'])->format('Y-m-d H:i:s');
        }

        $visit = AppointmentVisit::create($data);

        return response()->json(ApiResponse::success($visit, '回访记录创建成功'));
    }

    public function update(Request $request, int $id)
    {
        $visit = AppointmentVisit::find($id);
        if (!$visit) {
            return response()->json(ApiResponse::error(40401, '回访记录不存在'));
        }

        $data = $request->validate([
            'content' => 'sometimes|required|string|max:500',
            'result' => 'sometimes|required|integer|in:1,2,3',
            'next_visit_time' => 'nullable|date',
        ]);

        if (array_key_exists('next_visit_time', $data)) {
            if (!empty($data['next_visit_time'])) {
                $data['next_visit_time'] = \Carbon\Carbon::parse($data['next_visit_time'])->format('Y-m-d H:i:s');
            }
        }

        $visit->update($data);

        return response()->json(ApiResponse::success($visit, '回访记录更新成功'));
    }

    public function destroy(int $id)
    {
        $visit = AppointmentVisit::find($id);
        if (!$visit) {
            return response()->json(ApiResponse::error(40401, '回访记录不存在'));
        }

        $visit->delete();

        return response()->json(ApiResponse::success(null, '回访记录删除成功'));
    }
}
