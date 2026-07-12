<?php

namespace App\Apps\Onlinepay\Gateways;

use InvalidArgumentException;

class GatewayFactory
{
    private static array $gateways = [
        'wechat' => WechatGateway::class,
        'alipay' => AlipayGateway::class,
        'qqpay' => QQPayGateway::class,
        'unionpay' => UnionPayGateway::class,
    ];

    public static function register(string $code, string $gatewayClass): void
    {
        if (! is_subclass_of($gatewayClass, GatewayInterface::class)) {
            throw new InvalidArgumentException("网关类 {$gatewayClass} 必须实现 GatewayInterface 接口");
        }

        static::$gateways[$code] = $gatewayClass;
    }

    public static function make(string $channelCode): GatewayInterface
    {
        $gatewayClass = static::$gateways[$channelCode] ?? null;

        if ($gatewayClass === null) {
            throw new InvalidArgumentException("不支持的支付渠道：{$channelCode}");
        }

        return new $gatewayClass;
    }

    public static function getAvailableGateways(): array
    {
        $result = [];

        foreach (static::$gateways as $code => $gatewayClass) {
            $gateway = new $gatewayClass;
            $result[$code] = [
                'code' => $gateway->getChannelCode(),
                'name' => $gateway->getChannelName(),
                'class' => $gatewayClass,
            ];
        }

        return $result;
    }
}
