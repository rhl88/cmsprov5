<?php

namespace App\Apps\Payment\Gateways;

use InvalidArgumentException;

class GatewayFactory
{
    private static array $gateways = [
        'wechat' => WechatGateway::class,
        'alipay' => AlipayGateway::class,
        'unionpay' => UnionPayGateway::class,
        'stripe' => StripeGateway::class,
        'paypal' => PayPalGateway::class,
        'jdpay' => JDPayGateway::class,
        'qqpay' => QQPayGateway::class,
        'douyinpay' => DouyinGateway::class,
        'kuaishoupay' => KuaishouGateway::class,
        'baidupay' => BaiduGateway::class,
        'meituanpay' => MeituanGateway::class,
        'bestpay' => BestPayGateway::class,
        'dcep' => DCEPGateway::class,
        'lianlianpay' => LianLianGateway::class,
    ];

    private static array $aliases = [
        'unionpay_qr' => UnionPayGateway::class,
        'unionpay_wap' => UnionPayGateway::class,
        'unionpay_mobile' => UnionPayGateway::class,
        'jd_pay' => JDPayGateway::class,
        'qq_wallet' => QQPayGateway::class,
        'douyin' => DouyinGateway::class,
        'kuaishou' => KuaishouGateway::class,
        'baidu' => BaiduGateway::class,
        'meituan' => MeituanGateway::class,
        'bestpay' => BestPayGateway::class,
        'dcep' => DCEPGateway::class,
        'lianlian' => LianLianGateway::class,
    ];

    public static function register(string $code, string $gatewayClass): void
    {
        if (!is_subclass_of($gatewayClass, GatewayInterface::class)) {
            throw new InvalidArgumentException(
                "网关类 {$gatewayClass} 必须实现 GatewayInterface 接口"
            );
        }

        static::$gateways[$code] = $gatewayClass;
    }

    public static function make(string $channelCode): GatewayInterface
    {
        $gatewayClass = static::$gateways[$channelCode]
            ?? static::$aliases[$channelCode]
            ?? null;

        if ($gatewayClass === null) {
            throw new InvalidArgumentException(
                "不支持的支付渠道：{$channelCode}"
            );
        }

        return new $gatewayClass();
    }

    public static function getAvailableGateways(): array
    {
        $result = [];

        foreach (static::$gateways as $code => $gatewayClass) {
            $gateway = new $gatewayClass();
            $result[$code] = [
                'code' => $gateway->getChannelCode(),
                'name' => $gateway->getChannelName(),
                'class' => $gatewayClass,
            ];
        }

        return $result;
    }
}
