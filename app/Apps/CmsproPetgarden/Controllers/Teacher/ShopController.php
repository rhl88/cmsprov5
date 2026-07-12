<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Models\ClassModel;
use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Apps\CmsproPetgarden\Services\ShopService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ShopController extends Controller
{
    public function __construct(
        private ShopService $shopService
    ) {}

    /**
     * 商品列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $perPage = $request->input('per_page', 20);
        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $status = $request->filled('status') ? $request->input('status') : null;

        $items = $this->shopService->getItems('school', $teacher->id, $categoryId, $status, $perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 商品详情
     */
    public function show(int $id)
    {
        $item = $this->shopService->getItem($id);

        if (!$item || $item->source !== 'school') {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher || $item->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40301, '无权查看该商品'));
        }

        return response()->json(ApiResponse::success($item));
    }

    /**
     * 添加商品
     */
    public function store(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $data = $request->validate([
            'name'             => 'required|string|max:100',
            'category_id'      => 'nullable|integer',
            'type'             => 'nullable|string|max:30',
            'price'            => 'required|integer|min:0',
            'stock'            => 'required|integer',
            'status'           => 'nullable|string|max:20|in:available,unavailable',
            'is_pet_supplies'  => 'nullable|integer|in:0,1',
            'mood_increase'    => 'nullable|integer|min:0',
            'hunger_increase'  => 'nullable|integer|min:0',
            'description'      => 'nullable|string',
            'image'            => 'nullable|string|max:500',
        ]);

        $data['creator_id'] = $teacher->id;
        $data['source'] = 'school';
        $data['status'] = $data['status'] ?? 'available';
        $data['is_pet_supplies'] = $data['is_pet_supplies'] ?? 0;
        $data['mood_increase'] = $data['mood_increase'] ?? 0;
        $data['hunger_increase'] = $data['hunger_increase'] ?? 0;

        $item = $this->shopService->createItem($data);

        return response()->json(ApiResponse::success($item, '添加成功'));
    }

    /**
     * 编辑商品
     */
    public function update(Request $request, int $id)
    {
        $item = $this->shopService->getItem($id);
        if (!$item || $item->source !== 'school') {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher || $item->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40301, '无权编辑该商品'));
        }

        $data = $request->validate([
            'name'             => 'sometimes|string|max:100',
            'category_id'      => 'nullable|integer',
            'type'             => 'nullable|string|max:30',
            'price'            => 'sometimes|integer|min:0',
            'stock'            => 'sometimes|integer',
            'status'           => 'nullable|string|max:20|in:available,unavailable',
            'is_pet_supplies'  => 'nullable|integer|in:0,1',
            'mood_increase'    => 'nullable|integer|min:0',
            'hunger_increase'  => 'nullable|integer|min:0',
            'description'      => 'nullable|string',
            'image'            => 'nullable|string|max:500',
        ]);

        $item = $this->shopService->updateItem($id, $data);

        return response()->json(ApiResponse::success($item, '更新成功'));
    }

    /**
     * 删除商品
     */
    public function destroy(int $id)
    {
        $item = $this->shopService->getItem($id);
        if (!$item || $item->source !== 'school') {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher || $item->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40301, '无权删除该商品'));
        }

        $this->shopService->deleteItem($id);

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 切换上架/下架状态
     */
    public function toggleStatus(int $id)
    {
        $item = $this->shopService->getItem($id);
        if (!$item || $item->source !== 'school') {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher || $item->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40301, '无权操作该商品'));
        }

        $item = $this->shopService->toggleItemStatus($id);

        return response()->json(ApiResponse::success($item, '状态切换成功'));
    }

    /**
     * 购买记录
     */
    public function records(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $perPage = $request->input('per_page', 20);
        $records = $this->shopService->getRecords('school', $teacher->id, null, $perPage);

        return response()->json(ApiResponse::paginate($records));
    }

    /**
     * 分类列表
     */
    public function getCategories()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $categories = $this->shopService->getCategories($teacher->id);

        return response()->json(ApiResponse::success($categories));
    }

    /**
     * 添加分类
     */
    public function storeCategory(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:50',
        ]);

        $data['creator_id'] = $teacher->id;
        $category = $this->shopService->createCategory($data);

        return response()->json(ApiResponse::success($category, '分类添加成功'));
    }

    /**
     * 编辑分类
     */
    public function updateCategory(Request $request, int $id)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:50',
        ]);

        $category = $this->shopService->updateCategory($id, $data);

        return response()->json(ApiResponse::success($category, '分类编辑成功'));
    }

    /**
     * 删除分类
     */
    public function destroyCategory(int $id)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $this->shopService->deleteCategory($id);

        return response()->json(ApiResponse::success(null, '分类删除成功'));
    }

    /**
     * 发放商品
     */
    public function grantItem(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer',
            'item_id'      => 'required|integer',
            'quantity'     => 'required|integer|min:1',
        ]);

        $item = $this->shopService->getItem($data['item_id']);
        if (!$item || $item->source !== 'school' || $item->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40401, '商品不存在'));
        }

        // 过滤出属于老师班级的学生
        $validStudentIds = Student::whereIn('id', $data['student_ids'])
            ->where('class_id', function ($query) use ($teacher) {
                $query->select('id')
                    ->from('app_cmspro_petgarden_classes')
                    ->where('teacher_id', $teacher->id);
            })->pluck('id')->toArray();

        if (empty($validStudentIds)) {
            return response()->json(ApiResponse::error(40001, '没有有效的学生'));
        }

        $successCount = 0;
        $failedStudents = [];

        foreach ($validStudentIds as $studentId) {
            try {
                $this->shopService->grantItem($studentId, $data['item_id'], $data['quantity']);
                $successCount++;
            } catch (\Exception $e) {
                $failedStudents[] = [
                    'student_id' => $studentId,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        $message = "商品发放成功，共发放给 {$successCount} 名学生";
        if (!empty($failedStudents)) {
            $message .= '，' . count($failedStudents) . ' 名学生发放失败';
        }

        return response()->json(ApiResponse::success([
            'success_count' => $successCount,
            'failed_count' => count($failedStudents),
            'failed_students' => $failedStudents,
        ], $message));
    }

    /**
     * 获取班级学生列表
     */
    public function getStudents(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $query = Student::with('user')
            ->where('class_id', function ($q) use ($teacher) {
                $q->select('id')
                    ->from('app_cmspro_petgarden_classes')
                    ->where('teacher_id', $teacher->id);
            });

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('name', 'like', "%{$keyword}%");
        }

        $students = $query->orderBy('name')->get();

        return response()->json(ApiResponse::success($students));
    }
}
