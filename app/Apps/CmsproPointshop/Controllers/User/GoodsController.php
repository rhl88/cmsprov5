<?php

namespace App\Apps\CmsproPointshop\Controllers\User;

use App\Apps\CmsproPointshop\Services\GoodsService;
use App\Apps\Finance\Services\AccountService as FinanceAccountService;
use App\Apps\Points\Services\AccountService as PointsAccountService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class GoodsController extends Controller
{
    protected $goodsService;
    protected $pointsAccountService;
    protected $financeAccountService;

    public function __construct(GoodsService $goodsService, PointsAccountService $pointsAccountService, FinanceAccountService $financeAccountService)
    {
        $this->goodsService = $goodsService;
        $this->pointsAccountService = $pointsAccountService;
        $this->financeAccountService = $financeAccountService;
    }

    public function index(Request $request)
    {
        return response()->json($this->goodsService->getUserList($request->all()));
    }

    public function show(int $id)
    {
        return response()->json($this->goodsService->showForUser($id));
    }

    public function categories()
    {
        $categories = \App\Apps\CmsproPointshop\Models\Category::where('status', 1)
            ->orderBy('sort', 'asc')
            ->get(['id', 'name', 'icon']);
        return response()->json(ApiResponse::success($categories));
    }

    public function pointsBalance()
    {
        $userId = auth()->id();
        $pointsTypeId = $this->getConfigValue('points_type_id', '1');
        $balance = $this->pointsAccountService->getBalance($userId, (int) $pointsTypeId);
        return response()->json(ApiResponse::success(['balance' => $balance]));
    }

    public function cashBalance()
    {
        $userId = auth()->id();
        $currencyTypeId = $this->getConfigValue('currency_type_id', '1');
        $balance = $this->financeAccountService->getBalance($userId, (int) $currencyTypeId);
        return response()->json(ApiResponse::success(['balance' => $balance]));
    }

    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_pointshop_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
