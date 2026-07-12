<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\StatsService;
use Illuminate\Routing\Controller;

class StatsController extends Controller
{
    protected $statsService;

    public function __construct(StatsService $statsService)
    {
        $this->statsService = $statsService;
    }

    public function index()
    {
        return response()->json($this->statsService->getOverview());
    }
}
