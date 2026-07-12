<?php

namespace App\Apps\CmsproOpencode\Controllers\Admin;

use App\Apps\CmsproOpencode\Services\LogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class IndexController extends Controller
{
    protected LogService $logService;

    public function __construct()
    {
        $this->logService = new LogService();
    }

    public function index()
    {
        $stats = $this->logService->getStats();
        $logEnabled = config('apps.cmspro.opencode.log_enabled', false);

        return view('cmspro.opencode::Admin.index', compact('stats', 'logEnabled'));
    }

    public function getLogs(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) min($request->get('per_page', 50), 200);
        $status = (string) ($request->get('status') ?? '');

        $result = $this->logService->getLogs($page, $perPage, $status);
        return response()->json($result);
    }

    public function clearLogs(): JsonResponse
    {
        $this->logService->clearLogs();
        return response()->json(['success' => true, 'message' => '日志已清空']);
    }
}
