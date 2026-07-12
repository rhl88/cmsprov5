<?php

namespace App\Apps\CmsproAppointment\Controllers\Home;

use App\Apps\CmsproAppointment\Models\Doctor;
use App\Apps\CmsproAppointment\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SearchController extends Controller
{
    /**
     * 搜索页面
     */
    public function index(Request $request)
    {
        $keyword = $request->input('keyword', '');
        $type = $request->input('type', 'all');

        $institutions = collect();
        $doctors = collect();

        if ($keyword) {
            if ($type === 'all' || $type === 'institution') {
                $institutions = Institution::where('status', 1)
                    ->where(function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                          ->orWhere('short_name', 'like', "%{$keyword}%");
                    })
                    ->orderBy('is_featured', 'desc')
                    ->limit(20)
                    ->get();
            }

            if ($type === 'all' || $type === 'doctor') {
                $doctors = Doctor::with('institution')
                    ->where('status', 1)
                    ->where(function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                          ->orWhere('specialty', 'like', "%{$keyword}%");
                    })
                    ->orderBy('is_featured', 'desc')
                    ->limit(20)
                    ->get();
            }
        }

        return view('cmspro.appointment::Home.search.index', compact('keyword', 'type', 'institutions', 'doctors'));
    }
}
