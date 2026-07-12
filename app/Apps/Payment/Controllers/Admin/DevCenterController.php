<?php

namespace App\Apps\Payment\Controllers\Admin;

use App\Apps\Payment\Models\PayProjectApiKey;
use App\Apps\Payment\Services\ApiSignatureService;
use App\Apps\Payment\Services\EncryptionService;
use App\Apps\Payment\Services\MaskingService;
use App\Apps\Payment\Models\PayProject;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DevCenterController extends Controller
{
    public function index()
    {
        return view('payment::devcenter.index');
    }

    public function projects()
    {
        $projects = PayProject::where('status', 1)->with('apiKeys')->get();
        $masking = app(MaskingService::class);

        $projects->each(function ($project) use ($masking) {
            $project->apiKeys->each(function ($key) use ($masking) {
                $key->api_key_display = $masking->maskApiKey($key->api_key);
                $key->api_secret_display = $masking->maskSecret($key->api_secret);
            });
        });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $projects,
        ]);
    }

    public function sign(Request $request)
    {
        $data = $request->validate([
            'app_id' => 'required|string',
            'params' => 'required|array',
        ]);

        $apiKey = PayProjectApiKey::where('api_key', $data['app_id'])->first();

        if (!$apiKey) {
            return response()->json(['code' => 400, 'message' => 'API Key不存在', 'data' => null], 400);
        }

        $project = $apiKey->project;
        if (!$project || $project->status !== 1) {
            return response()->json(['code' => 400, 'message' => '项目不存在或已禁用', 'data' => null], 400);
        }

        $decryptedSecret = app(EncryptionService::class)->decryptString($apiKey->api_secret);

        $params = $data['params'];
        $params['app_id'] = $data['app_id'];
        $params['timestamp'] = time();
        $params['nonce'] = bin2hex(random_bytes(16));

        $signature = app(ApiSignatureService::class)->computeSignature($params, $decryptedSecret);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'sign' => $signature,
                'params' => $params,
            ],
        ]);
    }
}
