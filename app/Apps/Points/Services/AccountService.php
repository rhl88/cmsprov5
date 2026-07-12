<?php

namespace App\Apps\Points\Services;

use App\Apps\Points\Models\Account;
use App\Apps\Points\Models\PointsType;
use App\Apps\Points\Models\Transaction;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function getList(array $params): array
    {
        $query = Account::with('user');

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->whereHas('user', function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                  ->orWhere('nickname', 'like', "%{$params['keyword']}%")
                  ->orWhere('email', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $pointsTypes = PointsType::where('status', 1)->orderBy('sort')->get();
        $items->through(function ($account) use ($pointsTypes) {
            return $this->formatAccount($account, $pointsTypes);
        });

        return ApiResponse::paginate($items);
    }

    public function show(int $id): array
    {
        $account = Account::with('user')->find($id);
        if (!$account) {
            return ApiResponse::error(40401, '账户不存在');
        }

        $pointsTypes = PointsType::where('status', 1)->orderBy('sort')->get();
        return ApiResponse::success($this->formatAccount($account, $pointsTypes));
    }

    public function adjust(int $userId, int $pointsTypeId, int $amount, string $description): Transaction
    {
        return $this->changeBalance($userId, $pointsTypeId, $amount, 'admin', '', $description);
    }

    public function earn(int $userId, int $pointsTypeId, int $amount, string $source, string $sourceId, string $description): Transaction
    {
        return $this->changeBalance($userId, $pointsTypeId, $amount, $source, $sourceId, $description);
    }

    public function deduct(int $userId, int $pointsTypeId, int $amount, string $source, string $sourceId, string $description): Transaction
    {
        return $this->changeBalance($userId, $pointsTypeId, -$amount, $source, $sourceId, $description);
    }

    public function getBalance(int $userId, int $pointsTypeId): int
    {
        $type = PointsType::find($pointsTypeId);
        if (!$type) {
            return 0;
        }

        $account = Account::where('user_id', $userId)->first();
        if (!$account) {
            return 0;
        }

        $column = 'score_' . $type->code;
        return isset($account->$column) ? (int) $account->$column : 0;
    }

    public function getUserAccount(int $userId): array
    {
        $account = Account::where('user_id', $userId)->first();
        $pointsTypes = PointsType::where('status', 1)->orderBy('sort')->get();

        if (!$account) {
            $balances = $pointsTypes->map(function ($type) {
                return [
                    'type_id' => $type->id,
                    'type_name' => $type->name,
                    'code' => $type->code,
                    'unit' => $type->unit,
                    'balance' => 0,
                ];
            })->toArray();

            return ['balances' => $balances];
        }

        return ['balances' => $account->getBalances()];
    }

    protected function changeBalance(int $userId, int $pointsTypeId, int $amount, string $source, string $sourceId, string $description): Transaction
    {
        $type = PointsType::findOrFail($pointsTypeId);

        if (!$type->status->value) {
            throw new \RuntimeException('该积分类型已禁用');
        }

        return DB::transaction(function () use ($userId, $type, $amount, $source, $sourceId, $description) {
            $account = Account::where('user_id', $userId)->lockForUpdate()->first();
            if (!$account) {
                $account = Account::create(['user_id' => $userId]);
            }

            $column = 'score_' . $type->code;
            $balanceBefore = isset($account->$column) ? (int) $account->$column : 0;
            $balanceAfter = $balanceBefore + $amount;

            if ($balanceAfter < 0) {
                throw new \RuntimeException('积分不足');
            }

            $account->$column = $balanceAfter;
            $account->save();

            return Transaction::create([
                'user_id' => $userId,
                'points_type_id' => $type->id,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'change_type' => $amount > 0 ? 1 : 2,
                'source' => $source,
                'source_id' => $sourceId,
                'description' => $description,
            ]);
        });
    }

    protected function formatAccount(Account $account, $pointsTypes): array
    {
        $user = $account->user;
        $balances = [];
        foreach ($pointsTypes as $type) {
            $column = 'score_' . $type->code;
            $balances[] = [
                'type_id' => $type->id,
                'type_name' => $type->name,
                'code' => $type->code,
                'unit' => $type->unit,
                'balance' => isset($account->$column) ? (int) $account->$column : 0,
            ];
        }

        return [
            'id' => $account->id,
            'user_id' => $account->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'balances' => $balances,
            'status' => $account->status->value,
            'create_time' => $account->create_time ? $account->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $account->update_time ? $account->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
