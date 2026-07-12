<?php

namespace App\Apps\Appstore\Controllers;

use App\Apps\Appstore\Services\PurchaseService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Apps\Appstore\Models\MarketPurchase;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    protected PurchaseService $service;

    public function __construct(PurchaseService $service)
    {
        $this->service = $service;
    }

    /**
     * 创建购买订单
     */
    public function create(Request $request)
    {
        $request->validate([
            'app_id' => 'required|string|max:64',
            'channel' => 'required|string|in:wechat,alipay,qqpay,unionpay',
            'pay_method' => 'nullable|string|in:native,h5,jsapi,app,page,wap',
        ]);

        $adminId = auth('admin')->id();
        $result = $this->service->createPurchase(
            $adminId,
            $request->input('app_id'),
            $request->input('channel'),
            $request->input('pay_method', 'native')
        );

        return response()->json($result);
    }

    /**
     * 查询购买状态
     */
    public function status(Request $request)
    {
        $request->validate([
            'app_id' => 'required|string|max:64',
        ]);

        $adminId = auth('admin')->id();
        $result = $this->service->getPurchaseStatus($adminId, $request->input('app_id'));

        return response()->json($result);
    }

    /**
     * 已购买应用列表
     */
    public function list()
    {
        $adminId = auth('admin')->id();
        $result = $this->service->getPurchasedApps($adminId);

        return response()->json($result);
    }

    /**
     * 从服务端同步购买记录
     */
    public function sync()
    {
        $adminId = auth('admin')->id();
        $siteKey = env('CMSPRO_SITE_KEY', '');

        if (empty($siteKey)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50009, '站点未注册，无法同步'));
        }

        $result = $this->service->syncFromServer($siteKey, $adminId);

        return response()->json($result);
    }

    /**
     * 管理员 - 购买订单列表
     */
    public function adminList(Request $request)
    {
        $query = MarketPurchase::with(['app' => function ($q) {
            $q->select('app_id', 'name', 'author');
        }]);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('app_id')) {
            $query->where('app_id', $request->input('app_id'));
        }
        if ($request->filled('out_trade_no')) {
            $query->where('out_trade_no', $request->input('out_trade_no'));
        }
        if ($request->filled('start_date')) {
            $query->where('create_time', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->where('create_time', '<=', $request->input('end_date'));
        }

        $query->orderBy('create_time', 'desc');

        $result = $query->paginate($request->input('limit', 15));

        // 扁平化应用名称，适配 Layui 表格
        $items = $result->getCollection()->map(function ($item) {
            $arr = $item->toArray();
            $arr['app_name'] = isset($item->app) ? $item->app->name : $item->app_id;
            unset($arr['app']);
            return $arr;
        });
        $result->setCollection($items);

        return response()->json(ApiResponse::paginate($result));
    }
}
