<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Services\VerifyCodeService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class VerifyCodeController
{
    protected VerifyCodeService $verifyCodeService;

    public function __construct(VerifyCodeService $verifyCodeService)
    {
        $this->verifyCodeService = $verifyCodeService;
    }

    public function emailCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'type' => 'nullable|integer|in:1,2,3,4,5',
        ]);

        try {
            $type = $request->input('type', 2);
            $this->verifyCodeService->sendEmailCode($request->input('email'), $type);

            return response()->json(ApiResponse::success(null, '验证码已发送'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function phoneCode(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'type' => 'nullable|integer|in:1,2,3,4,5',
        ]);

        try {
            $type = $request->input('type', 2);
            $this->verifyCodeService->sendPhoneCode($request->input('phone'), $type);

            return response()->json(ApiResponse::success(null, '验证码已发送'));
        } catch (\RuntimeException $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }
}
