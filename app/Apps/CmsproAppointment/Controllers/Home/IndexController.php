<?php

namespace App\Apps\CmsproAppointment\Controllers\Home;

use App\Apps\CmsproAppointment\Models\Institution;
use App\Apps\CmsproAppointment\Models\Doctor;
use Illuminate\Routing\Controller;

class IndexController extends Controller
{
    /**
     * 预约门户首页
     */
    public function index()
    {
        // 推荐机构
        $featuredInstitutions = Institution::where('status', 1)
            ->where('is_featured', 1)
            ->orderBy('sort', 'asc')
            ->limit(6)
            ->get();

        // 推荐名医
        $featuredDoctors = Doctor::with('institution')
            ->where('status', 1)
            ->where('is_featured', 1)
            ->orderBy('sort', 'asc')
            ->limit(8)
            ->get();

        return view('cmspro.appointment::Home.index', compact('featuredInstitutions', 'featuredDoctors'));
    }
}
