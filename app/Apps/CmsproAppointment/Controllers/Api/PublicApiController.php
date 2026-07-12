<?php

namespace App\Apps\CmsproAppointment\Controllers\Api;

use App\Apps\CmsproAppointment\Models\Department;
use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\Institution;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PublicApiController extends Controller
{
    /**
     * 机构列表（公开接口）
     */
    public function institutionList(Request $request)
    {
        $query = Institution::where('status', 1);

        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('short_name', 'like', "%{$keyword}%");
            });
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($level = $request->input('level')) {
            $query->where('level', $level);
        }

        if ($regionCode = $request->input('region_code')) {
            $query->where('region_code', 'like', "{$regionCode}%");
        }

        $query->orderBy('is_featured', 'desc')->orderBy('sort', 'asc');

        $perPage = $request->input('per_page', 15);
        $institutions = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($institutions));
    }

    /**
     * 机构详情（公开接口）
     */
    public function institutionShow($id)
    {
        $institution = Institution::with(['departments' => function ($q) {
            $q->where('status', 1)->orderBy('sort', 'asc');
        }])->where('status', 1)->find($id);

        if (!$institution) {
            return response()->json(ApiResponse::error(404, '机构不存在'));
        }

        return response()->json(ApiResponse::success($institution));
    }

    /**
     * 医生列表（公开接口）
     */
    public function doctorList(Request $request)
    {
        $query = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1);

        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('specialty', 'like', "%{$keyword}%");
            });
        }

        if ($institutionId = $request->input('institution_id')) {
            $query->where('institution_id', $institutionId);
        }

        if ($departmentId = $request->input('department_id')) {
            $query->whereHas('doctorDepartments', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId)->where('status', 1);
            });
        }

        if ($title = $request->input('title')) {
            $query->where('title', $title);
        }

        if ($request->input('is_expert')) {
            $query->where('is_expert', 1);
        }

        $query->orderBy('is_featured', 'desc')->orderBy('sort', 'asc');

        $perPage = $request->input('per_page', 15);
        $doctors = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($doctors));
    }

    /**
     * 医生详情（公开接口）
     */
    public function doctorShow($id)
    {
        $doctor = Doctor::with(['institution', 'doctorDepartments.department'])
            ->where('status', 1)
            ->find($id);

        if (!$doctor) {
            return response()->json(ApiResponse::error(404, '医生不存在'));
        }

        return response()->json(ApiResponse::success($doctor));
    }

    /**
     * 科室列表（公开接口）
     */
    public function departmentList(Request $request)
    {
        $query = Department::where('status', 1);

        if ($institutionId = $request->input('institution_id')) {
            $query->where('institution_id', $institutionId);
        }

        $departments = $query->orderBy('sort', 'asc')->get();

        // 构建树形结构
        $tree = $departments->where('parent_id', 0)->values()->map(function ($parent) use ($departments) {
            $parent->children = $departments->where('parent_id', $parent->id)->values();
            return $parent;
        });

        return response()->json(ApiResponse::success($tree));
    }

    /**
     * 搜索（公开接口）
     */
    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');
        $type = $request->input('type', 'all');

        if (!$keyword) {
            return response()->json(ApiResponse::error(400, '请输入搜索关键词'));
        }

        $result = [];

        if ($type === 'all' || $type === 'institution') {
            $result['institutions'] = Institution::where('status', 1)
                ->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('short_name', 'like', "%{$keyword}%");
                })
                ->orderBy('is_featured', 'desc')
                ->limit(20)
                ->get();
        }

        if ($type === 'all' || $type === 'doctor') {
            $result['doctors'] = Doctor::with('institution')
                ->where('status', 1)
                ->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('specialty', 'like', "%{$keyword}%");
                })
                ->orderBy('is_featured', 'desc')
                ->limit(20)
                ->get();
        }

        return response()->json(ApiResponse::success($result));
    }
}
