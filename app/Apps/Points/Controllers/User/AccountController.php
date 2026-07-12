<?php

namespace App\Apps\Points\Controllers\User;

use App\Apps\Points\Services\AccountService;
use App\Apps\Points\Services\PointsTypeService;
use App\Apps\Points\Services\TransactionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AccountController extends Controller
{
    protected $accountService;
    protected $transactionService;
    protected $pointsTypeService;

    public function __construct(AccountService $accountService, TransactionService $transactionService, PointsTypeService $pointsTypeService)
    {
        $this->accountService = $accountService;
        $this->transactionService = $transactionService;
        $this->pointsTypeService = $pointsTypeService;
    }

    public function index()
    {
        $userId = auth()->id();
        $result = $this->accountService->getUserAccount($userId);
        return response()->json(ApiResponse::success($result));
    }

    public function pointsTypes()
    {
        $list = $this->pointsTypeService->getAll();
        return response()->json(ApiResponse::success($list));
    }

    public function transactions(Request $request)
    {
        $userId = auth()->id();
        return response()->json(
            $this->transactionService->getUserTransactions($userId, $request->all())
        );
    }
}
