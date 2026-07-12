<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayChannel;
use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Models\PayProjectApiKey;
use App\Apps\Payment\Services\MaskingService;
use App\Apps\Payment\Services\ProjectApplyService;
use App\Apps\Payment\Services\ProjectService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index()
    {
        return view('payment::projects.index');
    }

    public function form(Request $request)
    {
        $id = $request->input('id');
        $project = $id ? PayProject::find($id) : null;

        return view('payment::projects.form', compact('project'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:50|unique:app_payment_projects,code',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'notify_url' => 'nullable|string|max:500',
            'callback_url' => 'nullable|string|max:500',
            'ip_whitelist' => 'nullable|array',
            'rate_limit' => 'nullable|integer',
            'status' => 'nullable|integer',
        ]);

        try {
            $project = app(ProjectService::class)->createProject($request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $project]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'notify_url' => 'nullable|string|max:500',
            'callback_url' => 'nullable|string|max:500',
            'ip_whitelist' => 'nullable|array',
            'rate_limit' => 'nullable|integer',
            'status' => 'nullable|integer',
        ]);

        try {
            $project = app(ProjectService::class)->updateProject((int) $id, $request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $project]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function destroy($id)
    {
        try {
            app(ProjectService::class)->deleteProject((int) $id);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        try {
            $project = PayProject::findOrFail($id);
            $project->status = $request->input('status');
            $project->save();

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $project]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function approve(Request $request, $id)
    {
        $request->validate([
            'remark' => 'nullable|string|max:500',
        ]);

        try {
            $result = app(ProjectApplyService::class)->approve(
                (int) $id,
                (string) ($request->input('remark', ''))
            );

            return response()->json([
                'code' => 0,
                'message' => '审核通过',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'remark' => 'required|string|max:500',
        ]);

        try {
            $result = app(ProjectApplyService::class)->reject(
                (int) $id,
                (string) $request->input('remark', '')
            );

            return response()->json([
                'code' => 0,
                'message' => '已拒绝',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }

    public function regenerateKey(Request $request, $id)
    {
        try {
            $apiKey = app(ProjectService::class)->generateApiKey((int) $id, $request->all());

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $apiKey]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function list(Request $request)
    {
        try {
            $result = app(ProjectService::class)->listProjects($request->all());

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $result['list'] ?? [],
                    'pagination' => [
                        'total' => $result['total'] ?? 0,
                        'page' => $result['page'] ?? 1,
                        'page_size' => $result['page_size'] ?? 15,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function simpleList()
    {
        try {
            $projects = PayProject::where('status', 1)
                ->get(['id', 'name', 'code']);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $projects]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function enabledChannels()
    {
        try {
            $channels = PayChannel::where('status', 1)
                ->get(['id', 'name', 'code', 'icon']);

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $channels,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'code' => 400,
                'message' => $e->getMessage(),
                'data' => null,
            ], 400);
        }
    }

    public function apiKeys($id)
    {
        try {
            $keys = PayProjectApiKey::where('project_id', $id)->get();
            $masking = app(MaskingService::class);
            $keys->each(function ($key) use ($masking) {
                $key->api_key = $masking->maskApiKey($key->api_key);
            });

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'items' => $keys,
                    'pagination' => [
                        'total' => $keys->count(),
                        'page' => 1,
                        'page_size' => $keys->count(),
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function deleteApiKey($id, $keyId)
    {
        try {
            app(ProjectService::class)->deleteApiKey((int) $id, (int) $keyId);

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
