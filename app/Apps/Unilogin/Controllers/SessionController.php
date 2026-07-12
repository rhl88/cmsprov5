<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\UserSession;
use App\Apps\Unilogin\Services\SessionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class SessionController
{
    protected SessionService $sessionService;

    public function __construct(SessionService $sessionService)
    {
        $this->sessionService = $sessionService;
    }

    public function index(Request $request)
    {
        $query = UserSession::orderBy('create_time', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('login_type')) {
            $query->where('login_type', $request->input('login_type'));
        }

        $perPage = min($request->input('per_page', 15), 50);
        $paginator = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    public function destroy(string $id)
    {
        $session = UserSession::find($id);

        if (!$session) {
            return response()->json(ApiResponse::error(40001, '会话不存在'));
        }

        $this->sessionService->invalidate($session->session_id);

        return response()->json(ApiResponse::success(null, '会话已注销'));
    }

    public function cleanup()
    {
        $count = $this->sessionService->cleanup();

        return response()->json(ApiResponse::success([
            'cleaned_count' => $count,
        ], "已清理{$count}个过期会话"));
    }
}
