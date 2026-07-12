<?php

namespace App\Apps\Onlinepay\Gateways;

interface GatewayInterface
{
    public function getChannelCode(): string;

    public function getChannelName(): string;

    public function createOrder(array $params, array $config): array;

    public function queryOrder(string $orderNo, array $config): array;

    public function closeOrder(string $orderNo, array $config): array;

    public function refund(array $params, array $config): array;

    public function queryRefund(string $refundNo, array $config): array;

    public function handleNotify(string $body, array $headers, array $config): array;
}
