<?php

namespace App\Apps\Payment\Controllers\Api;

use App\Apps\Payment\Services\ProjectApplyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProjectApplyController extends Controller
{
    public function apply(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:100',
            'app_description' => 'required|string|max:1000',
            'contact_name' => 'required|string|max:50',
            'contact_email' => 'required|email|max:100',
            'contact_phone' => 'required|string|max:20',
            'notify_url' => 'nullable|url|max:500',
            'callback_url' => 'nullable|url|max:500',
        ]);

        try {
            $result = app(ProjectApplyService::class)->submitApplication($request->all());

            return response()->json([
                'code' => 0,
                'message' => '申请已提交',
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

    public function status(Request $request)
    {
        $request->validate([
            'apply_key' => 'required|string',
        ]);

        try {
            $result = app(ProjectApplyService::class)->queryStatus($request->input('apply_key'));

            return response()->json([
                'code' => 0,
                'message' => 'success',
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

    public function credentials(Request $request)
    {
        $request->validate([
            'apply_key' => 'required|string',
            'apply_secret' => 'required|string',
        ]);

        try {
            $result = app(ProjectApplyService::class)->getCredentials(
                $request->input('apply_key'),
                $request->input('apply_secret')
            );

            return response()->json([
                'code' => 0,
                'message' => 'success',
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

    public function enabledChannels()
    {
        try {
            $result = app(ProjectApplyService::class)->getEnabledChannels();

            return response()->json([
                'code' => 0,
                'message' => 'success',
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
}
