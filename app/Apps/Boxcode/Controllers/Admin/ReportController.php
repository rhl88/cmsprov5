<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['status', 'page', 'limit']);
        return response()->json($this->reportService->getList($params));
    }

    public function update(Request $request, $id)
    {
        $status = $request->input('status');
        $result = $request->input('result', '');
        return response()->json($this->reportService->handle($id, $status, $result));
    }
}
