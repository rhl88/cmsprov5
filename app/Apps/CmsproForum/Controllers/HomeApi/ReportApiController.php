<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ReportApiController extends Controller
{
    /**
     * 举报
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:topic,reply',
            'id' => 'required|integer',
            'reason' => 'required|string|max:200',
            'description' => 'nullable|string|max:1000',
        ], [
            'type.required' => '举报类型不能为空',
            'type.in' => '无效的举报类型',
            'id.required' => '举报对象ID不能为空',
            'id.integer' => '举报对象ID格式不正确',
            'reason.required' => '举报原因不能为空',
            'reason.max' => '举报原因不能超过200个字符',
            'description.max' => '详细说明不能超过1000个字符',
        ]);

        $reportService = new ReportService();
        $result = $reportService->createReport(
            Auth::id(),
            $validated['type'],
            $validated['id'],
            $validated['reason'],
            $validated['description'] ?? null
        );

        return response()->json($result);
    }
}
