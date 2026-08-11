<?php

namespace App\Apps\Onlinepay\Services;

use App\Apps\Onlinepay\Events\TransferCompleted;
use App\Apps\Onlinepay\Gateways\GatewayFactory;
use App\Apps\Onlinepay\Models\Transfer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 微信商家转账服务
 *
 * 提供「商家转账到零钱」能力，供其他应用（如分销商城提现）发起转账。
 */
class TransferService
{
    /**
     * 发起商家转账到零钱（单笔）
     *
     * @param array $data 转账参数：openid、amount(元)、transfer_remark 必填；user_name、appid、out_batch_no、out_detail_no、notify_url 可选
     * @return array ['success' => bool, 'transfer_no' => string, 'status' => int, 'message' => string]
     */
    public function createTransfer(array $data): array
    {
        $openid = (string) ($data['openid'] ?? '');
        $amount = (float) ($data['amount'] ?? 0);
        $remark = (string) ($data['transfer_remark'] ?? '');

        if ($openid === '') {
            return ['success' => false, 'transfer_no' => '', 'status' => 0, 'message' => '缺少收款用户 openid'];
        }
        if ($amount <= 0) {
            return ['success' => false, 'transfer_no' => '', 'status' => 0, 'message' => '转账金额必须大于 0'];
        }
        if ($remark === '') {
            return ['success' => false, 'transfer_no' => '', 'status' => 0, 'message' => '转账备注不能为空'];
        }

        $outBatchNo = (string) ($data['out_batch_no'] ?? '');
        $outDetailNo = (string) ($data['out_detail_no'] ?? '');

        if ($outBatchNo === '') {
            $outBatchNo = $this->generateNo('BATCH');
        }
        if ($outDetailNo === '') {
            $outDetailNo = $this->generateNo('DETAIL');
        }

        // 幂等：批次号已存在则直接返回
        $existing = Transfer::where('out_batch_no', $outBatchNo)->first();
        if ($existing) {
            return [
                'success'     => true,
                'transfer_no' => $existing->transfer_no,
                'status'      => $existing->status,
                'message'     => '转账记录已存在',
            ];
        }

        $channelConfig = app(PayService::class)->getChannelConfig('wechat');
        if (!$channelConfig) {
            return ['success' => false, 'transfer_no' => '', 'status' => 0, 'message' => '微信支付渠道未配置或未启用'];
        }

        $gateway = GatewayFactory::make('wechat');

        $gatewayResult = $gateway->transfer([
            'openid'          => $openid,
            'amount'          => $amount,
            'transfer_remark' => $remark,
            'out_batch_no'    => $outBatchNo,
            'out_detail_no'   => $outDetailNo,
            'appid'           => $data['appid'] ?? $channelConfig['app_id'],
            'user_name'       => $data['user_name'] ?? '',
            'notify_url'      => $data['notify_url'] ?? $channelConfig['notify_url'] ?? '',
        ], $channelConfig);

        if (!$gatewayResult['success']) {
            Log::error('商家转账失败', ['error' => $gatewayResult['error'] ?? '']);

            return ['success' => false, 'transfer_no' => '', 'status' => 0, 'message' => $gatewayResult['error'] ?? '转账失败'];
        }

        $transferNo = $this->generateNo('TRF');

        $transfer = Transfer::create([
            'transfer_no'       => $transferNo,
            'out_batch_no'      => $outBatchNo,
            'out_detail_no'     => $outDetailNo,
            'appid'             => $data['appid'] ?? $channelConfig['app_id'],
            'openid'            => $openid,
            'amount'            => $amount,
            'transfer_remark'   => $remark,
            'user_name'         => $data['user_name'] ?? null,
            'status'            => 1, // 转账中
            'channel_batch_id'  => $gatewayResult['channel_batch_id'] ?? null,
        ]);

        return [
            'success'     => true,
            'transfer_no' => $transfer->transfer_no,
            'status'      => $transfer->status,
            'message'     => '转账已发起',
        ];
    }

    /**
     * 查询转账记录（本地）
     *
     * @param string $transferNo 系统转账单号或商户批次单号
     */
    public function queryTransfer(string $transferNo): array
    {
        $transfer = Transfer::where('transfer_no', $transferNo)
            ->orWhere('out_batch_no', $transferNo)
            ->first();

        if (!$transfer) {
            return ['success' => false, 'transfer' => null, 'message' => '转账记录不存在'];
        }

        return [
            'success'  => true,
            'transfer' => $transfer,
            'message'  => 'ok',
        ];
    }

    /**
     * 处理转账批次回调
     *
     * @param array $data 回调数据（含 out_batch_no、status 等）
     */
    public function handleTransferCallback(array $data): void
    {
        $outBatchNo = (string) ($data['out_batch_no'] ?? '');
        if ($outBatchNo === '') {
            Log::warning('转账回调缺少批次单号');
            return;
        }

        // 幂等锁：防止并发回调重复处理
        $idempotentKey = 'onlinepay:transfer:'.$outBatchNo;
        if (! Cache::add($idempotentKey, 1, 300)) {
            Log::info('转账回调重复投递，跳过', ['out_batch_no' => $outBatchNo]);
            return;
        }

        $transfer = Transfer::where('out_batch_no', $outBatchNo)->first();
        if (!$transfer) {
            Log::warning('转账回调批次不存在', ['out_batch_no' => $outBatchNo]);
            return;
        }

        $status = (int) ($data['status'] ?? 0);
        if ($status === 0) {
            Log::warning('转账回调状态无效', ['out_batch_no' => $outBatchNo]);
            return;
        }

        DB::transaction(function () use ($transfer, $status, $data) {
            $transfer->refresh();

            // 状态为待处理(0)或已终态时直接返回，幂等防重复；仅处理转账中(1)的转账
            if ($transfer->status !== 1) {
                return;
            }

            $updateData = [
                'status'          => $status,
                'channel_batch_id'=> $data['channel_batch_id'] ?? $transfer->channel_batch_id,
            ];

            if ($status === 2) {
                $updateData['success_time'] = now();
            }

            $transfer->update($updateData);
        });

        // 状态守卫后再派发事件（仅在本次回调确实更新了状态时触发）
        $transfer->refresh();
        if (in_array($transfer->status, [2, 3])) {
            event(new TransferCompleted($transfer));
        }
    }

    /**
     * 生成业务单号
     */
    protected function generateNo(string $prefix): string
    {
        return $prefix . date('YmdHis') . mt_rand(1000, 9999);
    }
}