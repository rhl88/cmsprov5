<?php

namespace App\Apps\CmsproFreebuffproxy\Controllers\Admin;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use App\Apps\CmsproFreebuffproxy\Services\SlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SlotController extends Controller
{
    protected SlotService $slotService;

    public function __construct()
    {
        $this->slotService = app(SlotService::class);
    }

    /**
     * 槽位管理页
     */
    public function index()
    {
        return view('cmspro.freebuffproxy::Admin.slots.index');
    }

    /**
     * 槽位列表数据（AJAX）
     */
    public function list(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) min($request->get('per_page', 20), 100);

        $query = Account::where('status', Account::STATUS_ACTIVE);

        $total = $query->count();
        $items = $query->orderBy('id', 'asc')
            ->forPage($page, $perPage)
            ->get();

        $items->transform(function ($item) {
            $item->slot_valid = $this->slotService->hasValidSlot($item);
            $item->slot_expired = $this->slotService->slotExpired($item);
            return $item;
        });

        return response()->json([
            'items'      => $items,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * 释放账号槽位
     */
    public function release(int $id): JsonResponse
    {
        $account = Account::findOrFail($id);
        $this->slotService->release($account);

        return response()->json([
            'code'    => 0,
            'success' => true,
            'message' => '槽位已释放',
        ]);
    }
}
