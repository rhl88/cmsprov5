<?php

namespace App\Apps\CmsproWebsite\Controllers\Admin;

use App\Apps\CmsproWebsite\Services\MessageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MessageApiController extends Controller
{
    protected $messageService;

    public function __construct(MessageService $messageService)
    {
        $this->messageService = $messageService;
    }

    public function index(Request $request)
    {
        $result = $this->messageService->getList($request->all());
        return response()->json($result);
    }

    public function show(int $id)
    {
        $result = $this->messageService->getById($id);
        // 查看时自动标记已读
        if ($result['code'] === 0) {
            $this->messageService->markAsRead($id);
        }
        return response()->json($result);
    }

    public function markRead(int $id)
    {
        return response()->json($this->messageService->markAsRead($id));
    }

    public function markProcessed(int $id)
    {
        return response()->json($this->messageService->markAsProcessed($id));
    }

    public function destroy(int $id)
    {
        return response()->json($this->messageService->delete($id));
    }

    public function batchMarkRead(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array'])['ids'];
        return response()->json($this->messageService->batchMarkRead($ids));
    }
}
