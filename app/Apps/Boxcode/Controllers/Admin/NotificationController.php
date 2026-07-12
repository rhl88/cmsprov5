<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class NotificationController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['user_id', 'type', 'page', 'limit']);
        return response()->json($this->notificationService->getList($params));
    }

    public function store(Request $request)
    {
        $data = $request->only(['type', 'title', 'content', 'user_id', 'pinned']);
        return response()->json($this->notificationService->create($data));
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['type', 'title', 'content', 'pinned']);
        return response()->json($this->notificationService->update($id, $data));
    }

    public function destroy($id)
    {
        return response()->json($this->notificationService->destroy($id));
    }
}
