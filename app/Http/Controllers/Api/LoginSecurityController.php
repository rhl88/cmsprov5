<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\LoginSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoginSecurityController extends Controller
{
    public function show(
        Request $request,
        LoginSecurityService $loginSecurity,
        string $scene
    ): JsonResponse {
        abort_unless(in_array($scene, ['admin', 'user'], true), 404);

        return response()->json(ApiResponse::success(
            $loginSecurity->issueCaptcha($request, $scene)
        ));
    }
}
