<?php

namespace App\Apps\Payment\Middleware;

use App\Apps\Payment\Services\ApiSignatureService;
use Closure;
use Illuminate\Http\Request;

class VerifyApiSignature
{
    public function handle(Request $request, Closure $next)
    {
        $params = $request->all();
        $headerSign = $request->header('X-Pay-Sign');
        $result = app(ApiSignatureService::class)->verify($params, $headerSign);

        if (!$result['valid']) {
            return response()->json([
                'code' => 401,
                'message' => $result['error'],
                'data' => null,
            ], 401);
        }

        $request->attributes->set('api_key', $result['api_key']);
        $project = $result['project'];
        if (!empty($project->ip_whitelist) && is_array($project->ip_whitelist)) {
            $clientIp = $request->ip();
            if (!in_array($clientIp, $project->ip_whitelist)) {
                return response()->json([
                    'code' => 403,
                    'message' => 'IP不在白名单中',
                    'data' => null,
                ], 403);
            }
        }
        $request->attributes->set('project', $result['project']);

        return $next($request);
    }
}
