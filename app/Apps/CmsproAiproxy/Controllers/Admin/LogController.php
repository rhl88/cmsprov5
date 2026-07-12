<?php

namespace App\Apps\CmsproAiproxy\Controllers\Admin;

use App\Apps\CmsproAiproxy\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LogController extends Controller
{
    protected $service;

    public function __construct(StatsService $service) { $this->service = $service; }

    public function index(Request $request) { return response()->json($this->service->getLogList($request->all())); }
}
