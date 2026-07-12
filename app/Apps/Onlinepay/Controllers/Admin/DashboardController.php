<?php

namespace App\Apps\Onlinepay\Controllers\Admin;

use App\Apps\Onlinepay\Services\StatService;
use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        return view('onlinepay::Admin.dashboard');
    }

    public function stats()
    {
        $stats = app(StatService::class)->getDashboardStats();

        return response()->json(['code' => 0, 'data' => $stats]);
    }
}
