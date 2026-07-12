<?php

namespace App\Apps\Payment\Gateways;

abstract class AbstractGateway implements GatewayInterface
{
    public function closeOrder(string $orderNo, array $config): array
    {
        return ['success' => true, 'message' => '关闭成功'];
    }

    public function queryRefund(string $refundNo, array $config): array
    {
        return ['success' => true, 'status' => 'processing', 'message' => '查询成功'];
    }

    protected function generateChannelOrderNo(): string
    {
        return $this->getChannelCode() . '_' . time() . mt_rand(1000, 9999);
    }
}
