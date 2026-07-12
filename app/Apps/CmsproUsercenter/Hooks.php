<?php

namespace App\Apps\CmsproUsercenter;

use App\Apps\CmsproUsercenter\Services\SyncService;
use App\Models\ConfigItem;
use App\Services\HookManager;

class Hooks
{
    public function register(HookManager $hooks): void
    {
        // 仅在主站模式下注册数据变动钩子
        $siteRole = $this->getConfigValue('site_role', 'master');
        if ($siteRole !== 'master') {
            return;
        }

        // 监听积分流水创建事件
        if (class_exists(\App\Apps\Points\Models\Transaction::class)) {
            \App\Apps\Points\Models\Transaction::created(function ($transaction) {
                $this->onPointsTransactionCreated($transaction);
            });
        }

        // 监听积分账户更新事件
        if (class_exists(\App\Apps\Points\Models\Account::class)) {
            \App\Apps\Points\Models\Account::updated(function ($account) {
                $this->onPointsAccountUpdated($account);
            });
        }

        // 监听财务流水创建事件
        if (class_exists(\App\Apps\Finance\Models\Transaction::class)) {
            \App\Apps\Finance\Models\Transaction::created(function ($transaction) {
                $this->onFinanceTransactionCreated($transaction);
            });
        }

        // 监听财务账户更新事件
        if (class_exists(\App\Apps\Finance\Models\Account::class)) {
            \App\Apps\Finance\Models\Account::updated(function ($account) {
                $this->onFinanceAccountUpdated($account);
            });
        }
    }

    protected function onPointsTransactionCreated($transaction): void
    {
        $syncService = app(SyncService::class);
        $syncService->pushToSlaves('points_transaction', (string) $transaction->id, [
            'id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'points_type_id' => $transaction->points_type_id,
            'amount' => $transaction->amount,
            'balance_before' => $transaction->balance_before,
            'balance_after' => $transaction->balance_after,
            'change_type' => $transaction->change_type,
            'source' => $transaction->source,
            'source_id' => $transaction->source_id,
            'description' => $transaction->description,
        ]);
    }

    protected function onPointsAccountUpdated($account): void
    {
        $syncService = app(SyncService::class);
        $balances = $account->getBalances();
        $balanceMap = [];
        foreach ($balances as $b) {
            $balanceMap[$b['code']] = $b['balance'];
        }

        $syncService->pushToSlaves('points_account', (string) $account->id, [
            'user_id' => $account->user_id,
            'balances' => $balanceMap,
        ]);
    }

    protected function onFinanceTransactionCreated($transaction): void
    {
        $syncService = app(SyncService::class);
        $syncService->pushToSlaves('finance_transaction', (string) $transaction->id, [
            'id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'currency_type_id' => $transaction->currency_type_id,
            'amount' => $transaction->amount,
            'balance_before' => $transaction->balance_before,
            'balance_after' => $transaction->balance_after,
            'change_type' => $transaction->change_type,
            'source' => $transaction->source,
            'source_id' => $transaction->source_id,
            'description' => $transaction->description,
        ]);
    }

    protected function onFinanceAccountUpdated($account): void
    {
        $syncService = app(SyncService::class);
        $balances = $account->getBalances();
        $balanceMap = [];
        foreach ($balances as $b) {
            $balanceMap[$b['code']] = $b['balance'];
        }

        $syncService->pushToSlaves('finance_account', (string) $account->id, [
            'user_id' => $account->user_id,
            'balances' => $balanceMap,
        ]);
    }

    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_usercenter_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
