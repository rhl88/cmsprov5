<?php

namespace App\Apps\Payclient\Controllers\Admin;

use App\Apps\Payclient\Models\PayClientNotifyLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotifyController extends Controller
{
    public function index()
    {
        return view('payclient::Admin.notifies');
    }

    public function list(Request $request)
    {
        try {
            $query = PayClientNotifyLog::query();

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $paginator->items(),
                    'pagination' => [
                        'total' => $paginator->total(),
                        'page' => $paginator->currentPage(),
                        'page_size' => $paginator->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
