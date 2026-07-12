<?php

namespace App\Apps\Cmsprohome\Services;

use App\Apps\Cmsprohome\Models\License;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * 授权管理服务层
 *
 * 提供 CmsPro 系统域名授权的完整业务逻辑，
 * 包括授权列表查询、新增、更新、删除、状态管理等操作。
 */
class LicenseService
{
    /**
     * 获取授权列表（分页）
     *
     * 支持关键词搜索、类型筛选、状态筛选和排序功能，
     * 返回符合条件的分页授权记录。
     *
     * @param array $params 查询参数，支持：
     *                      - keyword: 关键词（域名/客户名称模糊匹配）
     *                      - license_type: 授权类型（'all'表示不筛选）
     *                      - status: 状态（0=禁用, 1=启用, 空/null=全部）
     *                      - sort_field: 排序字段（默认 created_at）
     *                      - sort_order: 排序方向（默认 desc）
     *                      - page: 页码（默认 1）
     *                      - limit: 每页条数（默认 20）
     * @return LengthAwarePaginator 分页结果
     */
    public function getList(array $params = []): LengthAwarePaginator
    {
        $query = License::query();

        // 关键词搜索：同时匹配域名和客户名称
        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('domain', 'like', "%{$params['keyword']}%")
                  ->orWhere('customer_name', 'like', "%{$params['keyword']}%");
            });
        }

        // 授权类型筛选
        if (!empty($params['license_type']) && $params['license_type'] !== 'all') {
            $query->where('license_type', $params['license_type']);
        }

        // 状态筛选
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        // 排序处理
        $sortField = $params['sort_field'] ?? 'created_at';
        $sortOrder = $params['sort_order'] ?? 'desc';
        $query->orderBy($sortField, $sortOrder);

        // 分页参数
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        return $query->paginate($limit, ['*'], 'page', $page);
    }

    /**
     * 新增授权记录
     *
     * 验证域名唯一性和时间逻辑后创建新授权记录，
     * 域名自动去除首尾空格，状态默认为启用。
     *
     * @param array $data 授权数据（domain, license_type, customer_name,
     *                    authorized_at, expires_at, remark 等）
     * @return array 统一响应格式
     */
    public function create(array $data): array
    {
        // 域名去空格处理
        $data['domain'] = trim($data['domain']);

        // 检查域名唯一性
        if (License::where('domain', $data['domain'])->exists()) {
            return [
                'code' => 400,
                'message' => '该域名已存在',
                'data' => null,
            ];
        }

        // 检查时间逻辑：到期时间必须晚于授权时间
        if (isset($data['authorized_at']) && isset($data['expires_at'])) {
            if (strtotime($data['expires_at']) <= strtotime($data['authorized_at'])) {
                return [
                    'code' => 400,
                    'message' => '到期时间必须晚于授权时间',
                    'data' => null,
                ];
            }
        }

        // 设置默认状态
        $data['status'] = $data['status'] ?? 1;

        // 创建记录
        $license = License::create($data);

        return [
            'code' => 0,
            'message' => '创建成功',
            'data' => $license,
        ];
    }

    /**
     * 更新授权记录
     *
     * 根据ID查找记录并更新允许的字段，
     * 如修改域名需验证新域名唯一性（排除自身）。
     *
     * @param int   $id   记录ID
     * @param array $data 更新数据
     * @return array 统一响应格式
     */
    public function update(int $id, array $data): array
    {
        // 查找记录
        $license = License::find($id);
        if (!$license) {
            return [
                'code' => 404,
                'message' => '授权记录不存在',
                'data' => null,
            ];
        }

        // 如果修改了域名，检查新域名唯一性
        if (isset($data['domain'])) {
            $data['domain'] = trim($data['domain']);

            $exists = License::where('domain', $data['domain'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return [
                    'code' => 400,
                    'message' => '该域名已存在',
                    'data' => null,
                ];
            }
        }

        // 如果同时提供了授权时间和到期时间，检查时间逻辑
        if (isset($data['authorized_at']) && isset($data['expires_at'])) {
            if (strtotime($data['expires_at']) <= strtotime($data['authorized_at'])) {
                return [
                    'code' => 400,
                    'message' => '到期时间必须晚于授权时间',
                    'data' => null,
                ];
            }
        }

        // 过滤空值后更新（只更新 fillable 中允许的字段）
        $updateData = array_filter($data, fn($value) => $value !== '' && $value !== null);
        $license->update($updateData);

        return [
            'code' => 0,
            'message' => '更新成功',
            'data' => $license->fresh(),
        ];
    }

    /**
     * 删除授权记录
     *
     * 根据ID查找并删除指定授权记录。
     *
     * @param int $id 记录ID
     * @return array 统一响应格式
     */
    public function delete(int $id): array
    {
        $license = License::find($id);
        if (!$license) {
            return [
                'code' => 404,
                'message' => '授权记录不存在',
                'data' => null,
            ];
        }

        $license->delete();

        return [
            'code' => 0,
            'message' => '删除成功',
            'data' => null,
        ];
    }

    /**
     * 更新单个记录状态
     *
     * 启用或禁用指定的授权记录，
     * 返回消息根据状态值动态生成。
     *
     * @param int $id     记录ID
     * @param int $status 状态值（0=禁用, 1=启用）
     * @return array 统一响应格式
     */
    public function updateStatus(int $id, int $status): array
    {
        $license = License::find($id);
        if (!$license) {
            return [
                'code' => 404,
                'message' => '授权记录不存在',
                'data' => null,
            ];
        }

        $license->update(['status' => $status]);

        $statusText = $status === 1 ? '已启用' : '已禁用';

        return [
            'code' => 0,
            'message' => $statusText,
            'data' => $license->fresh(),
        ];
    }

    /**
     * 批量更新状态
     *
     * 对多个授权记录统一启用或禁用操作，
     * 返回受影响的记录数量。
     *
     * @param array $ids    ID数组
     * @param int   $status 状态值（0=禁用, 1=启用）
     * @return array 统一响应格式，data 包含受影响行数
     */
    public function batchUpdateStatus(array $ids, int $status): array
    {
        if (empty($ids)) {
            return [
                'code' => 400,
                'message' => '请选择要操作的记录',
                'data' => null,
            ];
        }

        $affected = License::whereIn('id', $ids)->update(['status' => $status]);

        return [
            'code' => 0,
            "message" => "成功更新{$affected}条记录",
            'data' => ['affected' => $affected],
        ];
    }

    /**
     * 根据域名查询有效授权
     *
     * 供前台 API 使用，查询指定域名的有效授权信息，
     * 只返回启用状态且未过期的记录。
     *
     * @param string $domain 域名字符串
     * @return License|null 授权对象或null
     */
    public function queryByDomain(string $domain): ?License
    {
        return License::byDomain($domain)
            ->valid()
            ->first();
    }

    /**
     * 根据ID获取单条记录
     *
     * 简单的 ID 查询，返回完整的授权记录对象。
     *
     * @param int $id 记录ID
     * @return License|null 授权对象或null
     */
    public function getById(int $id): ?License
    {
        return License::find($id);
    }
}
