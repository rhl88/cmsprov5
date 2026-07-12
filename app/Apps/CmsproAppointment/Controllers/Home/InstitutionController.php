<?php

namespace App\Apps\CmsproAppointment\Controllers\Home;

use App\Apps\CmsproAppointment\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InstitutionController extends Controller
{
    /**
     * 机构列表
     */
    public function index(Request $request)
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

        $query->orderBy('is_featured', 'desc')->orderBy('sort', 'asc');

        $institutions = $query->paginate(12);

        return view('cmspro.appointment::Home.institutions.index', compact('institutions'));
    }

    /**
     * 机构详情
     */
    public function show($id)
    {
        $institution = Institution::with(['departments' => function ($q) {
            $q->where('status', 1)->orderBy('sort', 'asc');
        }])->where('status', 1)->findOrFail($id);

        // 该机构下的医生
        $doctors = $institution->doctors()
            ->where('status', 1)
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort', 'asc')
            ->limit(20)
            ->get();

        return view('cmspro.appointment::Home.institutions.detail', compact('institution', 'doctors'));
    }
}
