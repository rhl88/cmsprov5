<?php

namespace App\Apps\Points\Services;

use App\Apps\Points\Models\Account;
use App\Apps\Points\Models\PointsType;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PointsTypeService
{
    public function getList(array $params): array
    {
        $query = PointsType::query();

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                  ->orWhere('code', 'like', "%{$params['keyword']}%");
            });
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        return ApiResponse::paginate($items);
    }

    public function getAll(): array
    {
        return PointsType::where('status', 1)->orderBy('sort')->orderBy('id')->get()->toArray();
    }

    public function store(array $data): array
    {
        $this->validateCode($data['code']);

        return DB::transaction(function () use ($data) {
            $type = PointsType::create($data);
            $this->addColumn($type);
            return ApiResponse::success($type, '创建成功');
        });
    }

    public function show(int $id): array
    {
        $type = PointsType::find($id);
        if (!$type) {
            return ApiResponse::error(40401, '积分类型不存在');
        }
        return ApiResponse::success($type);
    }

    public function update(int $id, array $data): array
    {
        $type = PointsType::find($id);
        if (!$type) {
            return ApiResponse::error(40401, '积分类型不存在');
        }

        if (isset($data['code']) && $data['code'] !== $type->code) {
            return ApiResponse::error(40001, '不允许修改类型编码');
        }

        $type->update($data);
        return ApiResponse::success($type, '更新成功');
    }

    public function destroy(int $id): array
    {
        $type = PointsType::find($id);
        if (!$type) {
            return ApiResponse::error(40401, '积分类型不存在');
        }

        $columnName = 'score_' . $type->code;
        if (Schema::hasColumn('app_points_accounts', $columnName)) {
            $hasBalance = Account::where($columnName, '!=', 0)->exists();
            if ($hasBalance) {
                return ApiResponse::error(40002, '存在余额不为0的账户，无法删除该类型');
            }
        }

        return DB::transaction(function () use ($type, $columnName) {
            if (Schema::hasColumn('app_points_accounts', $columnName)) {
                DB::statement("ALTER TABLE `app_points_accounts` DROP COLUMN `{$columnName}`");
            }
            $type->delete();
            return ApiResponse::success(null, '删除成功');
        });
    }

    public function updateStatus(int $id, int $status): array
    {
        $type = PointsType::find($id);
        if (!$type) {
            return ApiResponse::error(40401, '积分类型不存在');
        }

        $type->update(['status' => $status]);
        return ApiResponse::success($type, '状态更新成功');
    }

    protected function validateCode(string $code): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $code)) {
            throw new \InvalidArgumentException('类型编码只能包含小写字母、数字和下划线，且以字母开头');
        }

        if (PointsType::where('code', $code)->exists()) {
            throw new \InvalidArgumentException('该类型编码已存在');
        }

        $columnName = 'score_' . $code;
        if (Schema::hasColumn('app_points_accounts', $columnName)) {
            throw new \InvalidArgumentException('该类型编码对应的列已存在');
        }
    }

    protected function addColumn(PointsType $type): void
    {
        $columnName = 'score_' . $type->code;
        DB::statement("ALTER TABLE `app_points_accounts` ADD COLUMN `{$columnName}` BIGINT NOT NULL DEFAULT 0 COMMENT '{$type->name}余额'");
    }
}
