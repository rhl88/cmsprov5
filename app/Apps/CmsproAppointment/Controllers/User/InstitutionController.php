<?php

namespace App\Apps\CmsproAppointment\Controllers\User;

use App\Apps\CmsproAppointment\Models\Institution;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InstitutionController extends Controller
{
    /**
     * 机构列表（含筛选）
     */
    public function index(Request $request)
    {
        $query = Institution::with('departments')->where('status', 1);

        // 关键词搜索
        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('short_name', 'like', "%{$keyword}%");
            });
        }

        // 机构类型筛选
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        // 机构等级筛选
        if ($level = $request->input('level')) {
            $query->where('level', $level);
        }

        // 地区筛选（使用区划代码）
        if ($regionCode = $request->input('region_code')) {
            $query->where('region_code', 'like', "{$regionCode}%");
        }

        // 推荐优先
        $query->orderBy('is_featured', 'desc')->orderBy('sort', 'asc');

        $perPage = $request->input('per_page', 15);
        $institutions = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($institutions));
    }

    /**
     * 机构详情
     */
    public function show($id)
    {
        $institution = Institution::with(['departments' => function ($q) {
            $q->where('status', 1)->orderBy('sort', 'asc');
        }])->where('status', 1)->find($id);

        if (!$institution) {
            return response()->json(ApiResponse::error(404, '机构不存在'));
        }

        return response()->json(ApiResponse::success($institution));
    }
}
