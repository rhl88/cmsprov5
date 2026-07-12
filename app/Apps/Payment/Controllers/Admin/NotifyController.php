<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Services\NotifyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotifyController extends Controller
{
    public function index()
    {
        return view('payment::notify.records');
    }

    public function send($id)
    {
        try {
            $record = \App\Apps\Payment\Models\NotifyRecord::with(['project'])->findOrFail((int) $id);

            if (!$record->project) {
                return response()->json(['code' => 400, 'message' => '通知记录关联的项目不存在', 'data' => null], 400);
            }

            $result = app(NotifyService::class)->sendNow($record);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '发送失败', 'data' => null], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '发送成功',
                'data' => [
                    'status' => $result['status'] ?? null,
                    'response' => mb_substr($result['response'] ?? '', 0, 200),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function retry($id)
    {
        try {
            $result = app(NotifyService::class)->retry((int) $id);

            if (!$result) {
                return response()->json(['code' => 400, 'message' => '重试失败，通知记录不存在或已超过最大重试次数', 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $query = \App\Apps\Payment\Models\NotifyRecord::with(['project']);

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
            if ($request->filled('order_no')) {
                $query->where('order_no', 'like', '%' . $request->input('order_no') . '%');
            }
            if ($request->filled('order_id')) {
                $query->where('order_no', $request->input('order_id'));
            }

            $page = $request->input('page', 1);
            $pageSize = $request->input('limit', 15);

            $paginator = $query->orderBy('id', 'desc')
                ->paginate($pageSize, ['*'], 'page', $page);

            $items = collect($paginator->items())->map(function ($record) {
                $item = $record->toArray();
                $item['project_name'] = $record->project ? $record->project->name : '-';
                $item['next_retry_time'] = $item['next_retry_at'] ? $item['next_retry_at'] : '-';
                $item['create_time'] = $record->create_time ? $record->create_time->format('Y-m-d H:i:s') : '-';
                $item['response'] = is_string($item['response'] ?? null) ? mb_substr($item['response'], 0, 500) : ($item['response'] ? json_encode($item['response'], JSON_UNESCAPED_UNICODE) : '-');
                return $item;
            })->values()->toArray();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $items,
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

    public function templates(Request $request)
    {
        try {
            $result = app(NotifyService::class)->listTemplates([
                'type' => $request->input('type'),
                'status' => $request->input('status'),
                'limit' => $request->input('limit', 15),
            ]);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function storeTemplate(Request $request)
    {
        try {
            $data = $request->validate([
                'type' => 'required|string|max:30',
                'name' => 'required|string|max:100',
                'content' => 'required|array',
                'status' => 'integer',
            ]);

            $template = app(NotifyService::class)->createTemplate($data);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $template]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function updateTemplate(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'type' => 'string|max:30',
                'name' => 'string|max:100',
                'content' => 'array',
                'status' => 'integer',
            ]);

            $template = app(NotifyService::class)->updateTemplate((int) $id, $data);

            if (!$template) {
                return response()->json(['code' => 400, 'message' => '模板不存在', 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $template]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function deleteTemplate($id)
    {
        try {
            $result = app(NotifyService::class)->deleteTemplate((int) $id);

            if (!$result) {
                return response()->json(['code' => 400, 'message' => '模板不存在', 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
