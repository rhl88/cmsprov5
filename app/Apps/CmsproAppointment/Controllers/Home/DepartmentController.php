<?php

namespace App\Apps\CmsproAppointment\Controllers\Home;

use App\Apps\CmsproAppointment\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DepartmentController extends Controller
{
    /**
     * 科室列表
     */
    public function index(Request $request)
    {
        $institutionId = $request->input('institution_id');

        $query = Department::where('status', 1);

        if ($institutionId) {
            $query->where('institution_id', $institutionId);
        }

        $departments = $query->orderBy('sort', 'asc')->get();

        // 构建树形结构
        $tree = $departments->where('parent_id', 0)->map(function ($parent) use ($departments) {
            $parent->children = $departments->where('parent_id', $parent->id);
            return $parent;
        });

        return view('cmspro.appointment::Home.doctors.index', compact('tree', 'institutionId'));
    }
}
