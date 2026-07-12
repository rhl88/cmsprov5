<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayReconciliation;
use App\Apps\Payment\Services\ReconciliationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReconciliationController extends Controller
{
    public function index()
    {
        return view('payment::reconciliation.index');
    }

    public function create(Request $request)
    {
        $request->validate([
            'project_id' => 'required|integer',
            'channel_id' => 'required|integer',
            'date' => 'required|string',
        ]);

        try {
            $reconciliation = app(ReconciliationService::class)->createBatch(
                (int) $request->input('project_id'),
                (int) $request->input('channel_id'),
                $request->input('date')
            );

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $reconciliation]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function show($id)
    {
        $reconciliation = PayReconciliation::with(['details', 'diffs'])->find($id);

        return view('payment::reconciliation.detail', compact('reconciliation'));
    }

    public function reconcile(Request $request, $id)
    {
        $request->validate([
            'diff_id' => 'required|integer',
            'handle_result' => 'required|string',
        ]);

        try {
            $diff = app(ReconciliationService::class)->handleDiff(
                (int) $request->input('diff_id'),
                [
                    'handle_result' => $request->input('handle_result'),
                    'handler_id' => $request->user()->id ?? null,
                ]
            );

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $diff]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $query = PayReconciliation::with(['project', 'channel']);

            if ($request->filled('project_id')) {
                $query->where('project_id', $request->input('project_id'));
            }
            if ($request->filled('channel_id')) {
                $query->where('channel_id', $request->input('channel_id'));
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
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function detail($id)
    {
        try {
            $reconciliation = PayReconciliation::with(['project', 'channel', 'details', 'diffs'])->findOrFail($id);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $reconciliation]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function details($id)
    {
        try {
            $details = \App\Apps\Payment\Models\PayReconciliationDetail::where('reconciliation_id', $id)
                ->orderBy('id', 'desc')
                ->paginate(15);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $details->items(),
                    'pagination' => [
                        'total' => $details->total(),
                        'page' => $details->currentPage(),
                        'page_size' => $details->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function diffs($id)
    {
        try {
            $diffs = \App\Apps\Payment\Models\PayReconciliationDiff::where('reconciliation_id', $id)
                ->orderBy('id', 'desc')
                ->paginate(15);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $diffs->items(),
                    'pagination' => [
                        'total' => $diffs->total(),
                        'page' => $diffs->currentPage(),
                        'page_size' => $diffs->perPage(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
