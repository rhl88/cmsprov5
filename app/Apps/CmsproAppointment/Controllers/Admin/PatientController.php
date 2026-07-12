<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Models\Patient;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::with('user');

        if (isset($request->keyword) && $request->keyword !== '') {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('phone', 'like', "%{$keyword}%")
                  ->orWhere('id_card', 'like', "%{$keyword}%")
                  ->orWhere('medical_card_no', 'like', "%{$keyword}%");
            });
        }

        if (isset($request->status) && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $perPage = $request->per_page ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function show(int $id)
    {
        $patient = Patient::with(['user', 'appointments.doctor', 'appointments.department'])->find($id);
        if (!$patient) {
            return response()->json(ApiResponse::error(40401, '患者不存在'));
        }

        return response()->json(ApiResponse::success($patient));
    }
}
