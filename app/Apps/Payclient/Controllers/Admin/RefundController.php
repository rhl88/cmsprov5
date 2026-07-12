<?php

namespace App\Apps\Payclient\Controllers\Admin;

use App\Apps\Payclient\Services\RefundService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function __construct(
        private RefundService $refundService,
    ) {}

    public function index()
    {
        return view('payclient::Admin.refunds');
    }

    public function list(Request $request)
    {
        try {
            $filters = [];

            if ($request->filled('status')) {
                $filters['status'] = $request->input('status');
            }

            if ($request->filled('out_trade_no')) {
                $filters['out_trade_no'] = $request->input('out_trade_no');
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);
            $filters['per_page'] = $pageSize;

            $result = $this->refundService->listRefunds($filters);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['data'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['current_page'] ?? 1,
                        'page_size' => $result['per_page'] ?? $pageSize,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
