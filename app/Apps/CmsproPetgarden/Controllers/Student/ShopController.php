<?php

namespace App\Apps\CmsproPetgarden\Controllers\Student;

use App\Apps\CmsproPetgarden\Services\BackpackService;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Apps\CmsproPetgarden\Services\ShopService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ShopController extends Controller
{
    public function __construct(
        private ShopService $shopService,
        private BackpackService $backpackService
    ) {}

    /**
     * 商店浏览（学校+家庭商品）
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $source = $request->input('source', 'school');
        $perPage = $request->input('per_page', 20);
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;

        $items = $this->shopService->getItems($source, null, $categoryId, 'available', $perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 商品详情
     */
    public function show(int $id)
    {
        $item = $this->shopService->getItem($id);

        if (!$item || $item->status !== 'available') {
            return response()->json(ApiResponse::error(40401, '商品不存在或已下架'));
        }

        return response()->json(ApiResponse::success($item));
    }

    /**
     * 购买商品
     */
    public function purchase(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'item_id'  => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'source'   => 'required|string|in:school,family',
        ]);

        try {
            $record = $this->shopService->purchase(
                $student->id,
                $data['item_id'],
                $data['quantity'],
                $data['source']
            );

            return response()->json(ApiResponse::success($record, '购买成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /**
     * 购买记录
     */
    public function records(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $source = $request->input('source', 'school');
        $perPage = $request->input('per_page', 20);

        $records = $this->shopService->getRecords($source, null, $student->id, $perPage);

        return response()->json(ApiResponse::paginate($records));
    }

    /**
     * 背包列表
     */
    public function backpack()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $items = $this->backpackService->getBackpack($student->id);

        return response()->json(ApiResponse::success($items));
    }

    /**
     * 使用背包物品
     */
    public function useItem(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'item_id' => 'required|integer',
            'pet_id'  => 'required|integer',
        ]);

        try {
            $backpack = $this->backpackService->useItem(
                $student->id,
                $data['item_id'],
                $data['pet_id']
            );

            return response()->json(ApiResponse::success($backpack, '使用成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /**
     * 分类列表（按来源筛选）
     */
    public function getCategories(Request $request)
    {
        $source = $request->input('source', 'school');

        $categories = $this->shopService->getCategoriesBySource($source);

        return response()->json(ApiResponse::success($categories));
    }
}
