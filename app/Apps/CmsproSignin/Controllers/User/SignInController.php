<?php

namespace App\Apps\CmsproSignin\Controllers\User;

use App\Apps\CmsproSignin\Services\RewardService;
use App\Apps\CmsproSignin\Services\SlotMachineService;
use App\Apps\CmsproSignin\Services\SignInService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SignInController extends Controller
{
    protected $service;

    protected $rewardService;

    protected $slotMachineService;

    public function __construct(SignInService $service, RewardService $rewardService, SlotMachineService $slotMachineService)
    {
        $this->service = $service;
        $this->rewardService = $rewardService;
        $this->slotMachineService = $slotMachineService;
    }

    /**
     * 签到
     */
    public function signIn(Request $request)
    {
        $userId = auth()->id();
        return response()->json($this->service->signIn($userId));
    }

    /**
     * 获取签到状态
     */
    public function status(Request $request)
    {
        $userId = auth()->id();
        $status = $this->service->getUserStatus($userId);
        return response()->json([
            'code' => 0,
            'data' => $status,
        ]);
    }

    /**
     * 获取当月签到记录
     */
    public function monthly(Request $request)
    {
        $userId = auth()->id();
        $month = $request->input('month', '');
        $records = $this->service->getMonthlyRecords($userId, $month);
        return response()->json([
            'code' => 0,
            'data' => $records,
        ]);
    }

    /**
     * 获取奖励配置（用户端只读）
     */
    public function rewards(Request $request)
    {
        return response()->json(
            ApiResponse::success($this->rewardService->getAll())
        );
    }

    /**
     * 获取老虎机图案配置（用户端只读）
     */
    public function slots(Request $request)
    {
        return response()->json(
            ApiResponse::success($this->slotMachineService->getAll())
        );
    }
}
