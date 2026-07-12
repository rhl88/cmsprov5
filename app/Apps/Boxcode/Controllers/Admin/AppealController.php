<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\AppealService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AppealController extends Controller
{
    protected $appealService;

    public function __construct(AppealService $appealService)
    {
        $this->appealService = $appealService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['status', 'page', 'limit']);
        return response()->json($this->appealService->getList($params));
    }

    public function update(Request $request, $id)
    {
        $status = $request->input('status');
        $reviewNote = $request->input('review_note', '');
        $reviewerId = $request->user('admin')->id ?? 0;
        return response()->json($this->appealService->handle($id, $status, $reviewNote, $reviewerId));
    }
}
