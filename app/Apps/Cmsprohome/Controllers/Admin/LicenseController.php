<?php

namespace App\Apps\Cmsprohome\Controllers\Admin;

use App\Apps\Cmsprohome\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * 授权管理后台控制器
 *
 * 提供 CmsPro 系统域名授权的后台管理 API，
 * 包括授权列表查询、新增、更新、删除、状态管理等操作。
 */
class LicenseController extends Controller
{
    protected LicenseService $licenseService;

    public function __construct(LicenseService $licenseService)
    {
        $this->licenseService = $licenseService;
    }

    /**
     * 获取授权列表
     *
     * 支持关键词搜索、类型筛选、状态筛选和排序功能，
     * 返回符合条件的分页授权记录。
     *
     * GET /admin/cmsprohome/api/license
     */
    public function index(Request $request)
    {
        $params = $request->only([
            'keyword',
            'license_type',
            'status',
            'sort_field',
            'sort_order',
            'page',
            'limit',
        ]);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->licenseService->getList($params),
        ]);
    }

    /**
     * 新增授权
     *
     * 验证请求数据后创建新的授权记录，
     * 需提供域名、授权类型、客户名称、授权时间和到期时间。
     *
     * POST /admin/cmsprohome/api/license
     */
    public function store(Request $request)
    {
        $request->validate([
            'domain' => 'required|string|max:255',
            'license_type' => 'required|string|in:企业版,专业版,个人版',
            'customer_name' => 'required|string|max:255',
            'authorized_at' => 'required|date',
            'expires_at' => 'required|date|after:authorized_at',
            'status' => 'nullable|integer|in:0,1',
            'remark' => 'nullable|string|max:1000',
        ]);

        return response()->json($this->licenseService->create($request->all()));
    }

    /**
     * 获取单条授权详情
     *
     * 根据ID查询指定授权记录的完整信息。
     *
     * GET /admin/cmsprohome/api/license/{id}
     */
    public function show($id)
    {
        $license = $this->licenseService->getById((int) $id);

        if (!$license) {
            return response()->json([
                'code' => 404,
                'message' => '授权记录不存在',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'code' => 0,
            'message' => '获取成功',
            'data' => $license,
        ]);
    }

    /**
     * 更新授权
     *
     * 根据ID更新指定授权记录的信息，
     * 所有字段均为可选，支持部分更新。
     *
     * PUT /admin/cmsprohome/api/license/{id}
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'domain' => 'nullable|string|max:255',
            'license_type' => 'nullable|string|in:企业版,专业版,个人版',
            'customer_name' => 'nullable|string|max:255',
            'authorized_at' => 'nullable|date',
            'expires_at' => 'nullable|date',
            'status' => 'nullable|integer|in:0,1',
            'remark' => 'nullable|string|max:1000',
        ]);

        return response()->json($this->licenseService->update((int) $id, $request->all()));
    }

    /**
     * 删除授权
     *
     * 根据ID删除指定的授权记录。
     *
     * DELETE /admin/cmsprohome/api/license/{id}
     */
    public function destroy($id)
    {
        return response()->json($this->licenseService->delete((int) $id));
    }

    /**
     * 更新单个记录状态
     *
     * 启用或禁用指定的授权记录。
     *
     * PUT /admin/cmsprohome/api/license/{id}/status
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json(
            $this->licenseService->updateStatus((int) $id, (int) $request->input('status'))
        );
    }

    /**
     * 批量更新状态
     *
     * 对多个授权记录统一启用或禁用操作。
     *
     * POST /admin/cmsprohome/api/license/batch-status
     */
    public function batchUpdateStatus(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json(
            $this->licenseService->batchUpdateStatus(
                $request->input('ids'),
                (int) $request->input('status')
            )
        );
    }
}
