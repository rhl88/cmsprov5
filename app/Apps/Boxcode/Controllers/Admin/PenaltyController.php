<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\PenaltyService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PenaltyController extends Controller
{
    protected $penaltyService;

    public function __construct(PenaltyService $penaltyService)
    {
        $this->penaltyService = $penaltyService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['user_id', 'page', 'limit']);
        return response()->json($this->penaltyService->getList($params));
    }

    public function store(Request $request)
    {
        $data = $request->only(['user_id', 'level', 'reason', 'action', 'report_id', 'expires_at']);
        return response()->json($this->penaltyService->create($data));
    }
}
