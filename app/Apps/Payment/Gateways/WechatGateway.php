<?php

namespace App\Apps\Payment\Gateways;

use GuzzleHttp\Client;
use WeChatPay\Builder;
use WeChatPay\BuilderChainable;
use WeChatPay\Crypto\AesGcm;
use WeChatPay\Crypto\Rsa;
use WeChatPay\Formatter;
use WeChatPay\Util\PemUtil;
use Illuminate\Support\Facades\Log;

class WechatGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'wechat';
    }

    public function getChannelName(): string
    {
        return '微信支付';
    }

    public function createOrder(array $params, array $config): array
    {
        Log::info('WechatGateway: createOrder 开始', [
            'pay_method' => $params['pay_method'] ?? 'native',
            'amount' => $params['amount'] ?? 0,
            'out_trade_no' => $params['out_trade_no'] ?? '',
            'has_mch_id' => !empty($config['mch_id']),
            'has_private_key' => !empty($config['merchant_private_key_path']),
            'has_app_id' => !empty($config['app_id']),
            'has_serial' => !empty($config['merchant_cert_serial_no']),
        ]);

        $missing = $this->validateConfig($config);
        if (!empty($missing)) {
            Log::error('WechatGateway: 渠道配置不完整', ['missing_keys' => $missing]);
            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => '微信支付渠道配置不完整，缺少：' . implode('、', $missing),
            ];
        }

        try {
            $instance = $this->buildClient($config);
            $payMethod = $params['pay_method'] ?? 'native';
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $orderData = [
                'appid' => $config['app_id'],
                'mchid' => $config['mch_id'],
                'out_trade_no' => $params['order_no'] ?? $params['out_trade_no'],
                'description' => $params['subject'] ?? $params['order_no'],
                'notify_url' => $params['notify_url'] ?? $config['notify_url'] ?? '',
                'amount' => [
                    'total' => $amountInFen,
                    'currency' => 'CNY',
                ],
            ];

            Log::info('WechatGateway: 发送微信API请求', [
                'pay_method' => $payMethod,
                'out_trade_no' => $orderData['out_trade_no'],
                'amount_fen' => $amountInFen,
                'notify_url' => $orderData['notify_url'],
            ]);

            return match ($payMethod) {
                'native' => $this->createNativeOrder($instance, $orderData),
                'h5' => $this->createH5Order($instance, $orderData, $params),
                'jsapi' => $this->createJsapiOrder($instance, $orderData, $params),
                'app' => $this->createAppOrder($instance, $orderData),
                default => $this->createNativeOrder($instance, $orderData),
            };
        } catch (\Throwable $e) {
            Log::error('WechatGateway: createOrder 异常', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        $missing = $this->validateConfig($config);
        if (!empty($missing)) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => '渠道配置不完整，缺少：' . implode('、', $missing)];
        }

        try {
            $instance = $this->buildClient($config);

            $response = $instance->chain('v3/pay/transactions/out-trade-no')
                ->chain('_out_trade_no_')
                ->get([
                    'out_trade_no' => $orderNo,
                    'query' => ['mchid' => $config['mch_id']],
                ]);

            $result = json_decode($response->getBody()->getContents(), true);

            $statusMap = [
                'NOTPAY' => 'pending',
                'SUCCESS' => 'paid',
                'CLOSED' => 'closed',
                'REFUND' => 'refunded',
                'PAYERROR' => 'closed',
                'USERPAYING' => 'pending',
            ];

            $status = $statusMap[$result['trade_state'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'channel_order_no' => $result['transaction_id'] ?? '',
                'real_amount' => isset($result['amount']['total'])
                    ? bcdiv((string) $result['amount']['total'], '100', 2)
                    : null,
                'paid_at' => $result['success_time'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function closeOrder(string $orderNo, array $config): array
    {
        $missing = $this->validateConfig($config);
        if (!empty($missing)) {
            return ['success' => false, 'error' => '渠道配置不完整，缺少：' . implode('、', $missing)];
        }

        try {
            $instance = $this->buildClient($config);

            $instance->chain('v3/pay/transactions/out-trade-no')
                ->chain('_out_trade_no_')
                ->chain('close')
                ->post([
                    'out_trade_no' => $orderNo,
                    'json' => ['mchid' => $config['mch_id']],
                ]);

            return ['success' => true, 'error' => ''];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function refund(array $params, array $config): array
    {
        $missing = $this->validateConfig($config);
        if (!empty($missing)) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => '渠道配置不完整，缺少：' . implode('、', $missing)];
        }

        try {
            $instance = $this->buildClient($config);

            $refundAmount = (int) bcmul((string) $params['refund_amount'], '100', 0);
            $totalAmount = (int) bcmul((string) $params['total_amount'], '100', 0);

            $response = $instance->chain('v3/refund/domestic/refunds')
                ->post([
                    'json' => [
                        'out_trade_no' => $params['order_no'],
                        'out_refund_no' => $params['refund_no'],
                        'amount' => [
                            'refund' => $refundAmount,
                            'total' => $totalAmount,
                            'currency' => 'CNY',
                        ],
                        'reason' => $params['reason'] ?? '退款',
                        'notify_url' => $params['notify_url'] ?? '',
                    ],
                ]);

            $result = json_decode($response->getBody()->getContents(), true);

            $refundStatus = $result['status'] ?? 'PROCESSING';

            return [
                'success' => true,
                'channel_refund_no' => $result['refund_id'] ?? '',
                'refund_status' => $refundStatus === 'SUCCESS' ? 'success' : 'processing',
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            $inWechatpaySignature = $headers['wechatpay-signature'][0] ?? '';
            $inWechatpayTimestamp = $headers['wechatpay-timestamp'][0] ?? '';
            $inWechatpayNonce = $headers['wechatpay-nonce'][0] ?? '';
            $inWechatpaySerial = $headers['wechatpay-serial'][0] ?? '';

            if (empty($inWechatpaySerial) || empty($inWechatpaySignature) || empty($inWechatpayTimestamp) || empty($inWechatpayNonce)) {
                Log::warning('WechatGateway: 回调缺少必要验签头', [
                    'has_signature' => !empty($inWechatpaySignature),
                    'has_timestamp' => !empty($inWechatpayTimestamp),
                    'has_nonce' => !empty($inWechatpayNonce),
                ]);
                return $this->notifyFail('回调请求缺少必要的验签头信息');
            }

            $certs = $this->loadLocalCerts($config);

            if (!empty($certs) && isset($certs[$inWechatpaySerial])) {
                $verified = Rsa::verify(
                    "{$inWechatpayTimestamp}\n{$inWechatpayNonce}\n{$body}\n",
                    $inWechatpaySignature,
                    $certs[$inWechatpaySerial]
                );
                if (!$verified) {
                    return $this->notifyFail('签名验证失败');
                }
            } else {
                $refreshedCerts = $this->refreshPlatformCerts($config);
                if (!empty($refreshedCerts) && isset($refreshedCerts[$inWechatpaySerial])) {
                    $verified = Rsa::verify(
                        "{$inWechatpayTimestamp}\n{$inWechatpayNonce}\n{$body}\n",
                        $inWechatpaySignature,
                        $refreshedCerts[$inWechatpaySerial]
                    );
                    if (!$verified) {
                        return $this->notifyFail('签名验证失败');
                    }
                } else {
                    Log::warning('WechatGateway: 回调无匹配平台证书，跳过验签', ['serial' => $inWechatpaySerial]);
                }
            }

            $data = json_decode($body, true);
            $resource = $data['resource'] ?? [];

            $ciphertext = $resource['ciphertext'] ?? '';
            if (empty($ciphertext)) {
                Log::warning('WechatGateway: 回调体无加密数据', ['event_type' => $data['event_type'] ?? '']);
                return $this->notifyFail('回调体无加密数据');
            }

            $decrypted = AesGcm::decrypt(
                $ciphertext,
                $config['api_v3_key'],
                $resource['nonce'] ?? '',
                $resource['associated_data'] ?? ''
            );

            $result = json_decode($decrypted, true);

            if (!$result) {
                return $this->notifyFail('解密失败');
            }

            $eventType = $data['event_type'] ?? '';

            if (str_starts_with($eventType, 'REFUND.')) {
                $refundStatusMap = [
                    'SUCCESS' => 'success',
                    'CLOSED' => 'closed',
                    'ABNORMAL' => 'failed',
                ];
                $refundStatus = $refundStatusMap[$result['refund_status'] ?? ''] ?? 'processing';

                return [
                    'success' => true,
                    'notify_type' => 'refund',
                    'refund_no' => $result['out_refund_no'] ?? '',
                    'channel_refund_no' => $result['refund_id'] ?? '',
                    'refund_status' => $refundStatus,
                    'order_no' => $result['out_trade_no'] ?? '',
                    'error' => '',
                ];
            }

            $statusMap = [
                'SUCCESS' => 'paid',
                'CLOSED' => 'closed',
                'REFUND' => 'refunded',
            ];

            return [
                'success' => true,
                'order_no' => $result['out_trade_no'] ?? '',
                'channel_order_no' => $result['transaction_id'] ?? '',
                'status' => $statusMap[$result['trade_state'] ?? ''] ?? 'pending',
                'real_amount' => isset($result['amount']['total'])
                    ? bcdiv((string) $result['amount']['total'], '100', 2)
                    : null,
                'paid_at' => $result['success_time'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return $this->notifyFail($e->getMessage());
        }
    }

    private function validateConfig(array $config): array
    {
        $requiredKeys = ['mch_id', 'app_id', 'merchant_private_key_path', 'merchant_cert_serial_no', 'api_v3_key'];
        $missing = [];
        foreach ($requiredKeys as $key) {
            if (empty($config[$key])) {
                $missing[] = $key;
            }
        }
        return $missing;
    }

    private function buildClient(array $config): BuilderChainable
    {
        $privateKeyPath = storage_path($config['merchant_private_key_path']);

        Log::info('WechatGateway: 加载商户私钥', [
            'configured_path' => $config['merchant_private_key_path'],
            'resolved_path' => $privateKeyPath,
            'file_exists' => file_exists($privateKeyPath),
            'file_size' => file_exists($privateKeyPath) ? filesize($privateKeyPath) : 0,
        ]);

        $merchantPrivateKeyInstance = $this->loadPrivateKey($privateKeyPath);

        $certs = $this->loadPlatformCerts($config);

        $factoryConfig = [
            'mchid' => $config['mch_id'],
            'serial' => $config['merchant_cert_serial_no'] ?? '',
            'privateKey' => $merchantPrivateKeyInstance,
            'certs' => $certs,
        ];

        $wechatpaySerial = $this->resolveWechatpaySerial($config, $certs);
        if ($wechatpaySerial) {
            $factoryConfig['headers'] = [
                'Wechatpay-Serial' => $wechatpaySerial,
            ];
        }

        return Builder::factory($factoryConfig);
    }

    private function loadPrivateKey(string $privateKeyPath)
    {
        if (!file_exists($privateKeyPath)) {
            throw new \RuntimeException('商户私钥文件不存在: ' . $privateKeyPath);
        }

        $keyContent = file_get_contents($privateKeyPath);
        if ($keyContent === false) {
            throw new \RuntimeException('无法读取商户私钥文件: ' . $privateKeyPath);
        }

        $keyContent = trim($keyContent);
        $keyContent = str_replace(["\r\n", "\r"], "\n", $keyContent);

        return Rsa::from($keyContent, Rsa::KEY_TYPE_PRIVATE);
    }

    private function resolveWechatpaySerial(array $config, array $certs): string
    {
        if (!empty($config['wechat_public_key_id']) && isset($certs[$config['wechat_public_key_id']])) {
            return $config['wechat_public_key_id'];
        }

        $certSerials = array_filter(array_keys($certs), function ($key) {
            return !str_starts_with($key, 'PUB_KEY_ID_');
        });

        return $certSerials ? array_key_first($certSerials) : ($config['merchant_cert_serial_no'] ?? '');
    }

    private function loadPlatformCerts(array $config): array
    {
        $certDir = storage_path('certs/wechat');
        $merchantSerial = strtoupper($config['merchant_cert_serial_no'] ?? '');

        $certs = $this->loadLocalCerts($config);

        if (empty($certs)) {
            $certs = $this->downloadPlatformCerts($config, $certDir, $merchantSerial);
        }

        return $certs;
    }

    private function loadLocalCerts(array $config): array
    {
        $certDir = storage_path('certs/wechat');
        $merchantSerial = strtoupper($config['merchant_cert_serial_no'] ?? '');

        $certs = [];
        $platformCertFiles = glob($certDir . '/wechatpay_*.pem');

        if ($platformCertFiles && count($platformCertFiles) > 0) {
            foreach ($platformCertFiles as $certFile) {
                try {
                    $certContent = file_get_contents($certFile);
                    if ($certContent === false) {
                        continue;
                    }

                    if (strpos($certContent, 'BEGIN PUBLIC KEY') !== false && strpos($certContent, 'BEGIN CERTIFICATE') === false) {
                        continue;
                    }

                    $certInfo = openssl_x509_parse($certContent);
                    if ($certInfo && $certInfo['validTo_time_t'] < time()) {
                        Log::info('WechatGateway: 平台证书已过期，跳过', [
                            'file' => basename($certFile),
                            'expires' => date('Y-m-d H:i:s', $certInfo['validTo_time_t']),
                        ]);
                        continue;
                    }

                    $platformPublicKeyInstance = Rsa::from($certContent, Rsa::KEY_TYPE_PUBLIC);
                    $filename = basename($certFile);
                    if (preg_match('/wechatpay_([A-F0-9]+)\.pem/i', $filename, $matches)) {
                        $serial = $matches[1];
                    } else {
                        $serial = PemUtil::parseCertificateSerialNo($certContent);
                    }

                    if ($merchantSerial && strtoupper($serial) === $merchantSerial) {
                        continue;
                    }

                    $certs[$serial] = $platformPublicKeyInstance;
                } catch (\Throwable $e) {
                    Log::error('WechatGateway: 平台证书处理失败', ['file' => $certFile, 'error' => $e->getMessage()]);
                }
            }
        }

        if (!empty($config['wechat_public_key_id']) && !empty($config['wechat_public_key_path'])) {
            try {
                $publicKeyPath = storage_path($config['wechat_public_key_path']);
                if (file_exists($publicKeyPath)) {
                    $publicKeyContent = file_get_contents($publicKeyPath);
                    if (strpos($publicKeyContent, 'BEGIN CERTIFICATE') !== false) {
                        Log::error('WechatGateway: 公钥文件格式错误，该文件是平台证书而非公钥', [
                            'path' => $config['wechat_public_key_path'],
                        ]);
                    } else {
                        $publicKeyInstance = Rsa::from('file://' . $publicKeyPath, Rsa::KEY_TYPE_PUBLIC);
                        $certs[$config['wechat_public_key_id']] = $publicKeyInstance;
                    }
                } else {
                    Log::error('WechatGateway: 公钥文件不存在', ['path' => $publicKeyPath]);
                }
            } catch (\Throwable $e) {
                Log::error('WechatGateway: 公钥加载失败', ['path' => $config['wechat_public_key_path'] ?? '', 'error' => $e->getMessage()]);
            }
        }

        return $certs;
    }

    private function refreshPlatformCerts(array $config): array
    {
        $certDir = storage_path('certs/wechat');

        $lockFile = $certDir . '/.last_refresh';
        $lastRefresh = file_exists($lockFile) ? (int) file_get_contents($lockFile) : 0;
        if (time() - $lastRefresh < 300) {
            Log::info('WechatGateway: 证书刷新频率限制，跳过', ['last_refresh' => date('Y-m-d H:i:s', $lastRefresh)]);
            return $this->loadLocalCerts($config);
        }

        try {
            $merchantSerial = strtoupper($config['merchant_cert_serial_no'] ?? '');
            $downloadedCerts = $this->downloadPlatformCerts($config, $certDir, $merchantSerial);

            if (!is_dir($certDir)) {
                mkdir($certDir, 0755, true);
            }
            file_put_contents($lockFile, (string) time());

            $localCerts = $this->loadLocalCerts($config);
            return array_merge($downloadedCerts, $localCerts);
        } catch (\Throwable $e) {
            Log::error('WechatGateway: 证书刷新失败', ['error' => $e->getMessage()]);
            return $this->loadLocalCerts($config);
        }
    }

    private function downloadPlatformCerts(array $config, string $certDir, string $merchantSerial): array
    {
        if (!is_dir($certDir)) {
            mkdir($certDir, 0755, true);
        }

        $lockPath = $certDir . '/.download.lock';
        $lockHandle = fopen($lockPath, 'w');
        if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
            flock($lockHandle, LOCK_SH);
            fclose($lockHandle);
            return $this->loadLocalCerts($config);
        }

        try {
            $privateKeyPath = storage_path($config['merchant_private_key_path']);
            $merchantPrivateKeyInstance = Rsa::from('file://' . $privateKeyPath, Rsa::KEY_TYPE_PRIVATE);

            $client = new Client([
                'base_uri' => 'https://api.mch.weixin.qq.com/',
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json; charset=utf-8',
                ],
            ]);

            $nonce = Formatter::nonce();
            $timestamp = (string) Formatter::timestamp();
            $signature = Rsa::sign(
                Formatter::request('GET', '/v3/certificates', $timestamp, $nonce, ''),
                $merchantPrivateKeyInstance
            );
            $authorization = Formatter::authorization(
                $config['mch_id'], $nonce, $signature, $timestamp, $config['merchant_cert_serial_no']
            );

            $response = $client->get('/v3/certificates', [
                'headers' => ['Authorization' => $authorization],
            ]);

            $data = json_decode((string) $response->getBody(), true);

            if (!isset($data['data']) || empty($data['data'])) {
                throw new \RuntimeException('微信支付平台证书不可用');
            }

            $apiV3Key = $config['api_v3_key'];
            $certs = [];

            foreach ($data['data'] as $cert) {
                $encryptCertificate = $cert['encrypt_certificate'];
                $certContent = AesGcm::decrypt(
                    $encryptCertificate['ciphertext'],
                    $apiV3Key,
                    $encryptCertificate['nonce'],
                    $encryptCertificate['associated_data']
                );

                if (empty($certContent)) {
                    continue;
                }

                $serialNo = $cert['serial_no'] ?? '';
                if ($merchantSerial && strtoupper($serialNo) === $merchantSerial) {
                    continue;
                }

                $certInfo = openssl_x509_parse($certContent);
                if (!$certInfo || $certInfo['validTo_time_t'] < time()) {
                    Log::warning('WechatGateway: 下载的平台证书已过期，跳过', ['serial' => $serialNo]);
                    continue;
                }

                $savePath = $certDir . '/wechatpay_' . $serialNo . '.pem';
                file_put_contents($savePath, $certContent);

                $platformPublicKeyInstance = Rsa::from($certContent, Rsa::KEY_TYPE_PUBLIC);
                $certs[$serialNo] = $platformPublicKeyInstance;
            }

            $this->cleanupExpiredCerts($certDir);

            if (!empty($certs)) {
                Log::info('WechatGateway: 平台证书自动下载成功', ['count' => count($certs)]);
            }

            return $certs;
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new \RuntimeException('下载微信支付平台证书失败：' . $e->getMessage());
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function cleanupExpiredCerts(string $certDir): void
    {
        $certFiles = glob($certDir . '/wechatpay_*.pem');
        if (!$certFiles) {
            return;
        }

        foreach ($certFiles as $certFile) {
            try {
                $content = file_get_contents($certFile);
                if ($content === false) {
                    continue;
                }
                $info = openssl_x509_parse($content);
                if ($info && $info['validTo_time_t'] < time()) {
                    unlink($certFile);
                    Log::info('WechatGateway: 过期平台证书已清理', ['file' => basename($certFile)]);
                }
            } catch (\Throwable $e) {
                Log::warning('WechatGateway: 清理证书文件失败', ['file' => basename($certFile), 'error' => $e->getMessage()]);
            }
        }
    }

    private function createNativeOrder(BuilderChainable $instance, array $orderData): array
    {
        $response = $instance->chain('v3/pay/transactions/native')
            ->post(['json' => $orderData]);

        $result = json_decode($response->getBody()->getContents(), true);

        Log::info('WechatGateway: Native API 响应', [
            'http_status' => $response->getStatusCode(),
            'has_code_url' => !empty($result['code_url']),
        ]);

        if (isset($result['code']) && $result['code'] !== 'SUCCESS') {
            Log::error('WechatGateway: Native 下单失败', [
                'code' => $result['code'] ?? '',
                'message' => $result['message'] ?? '',
            ]);
            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => '微信支付错误: [' . ($result['code'] ?? '') . '] ' . ($result['message'] ?? json_encode($result, JSON_UNESCAPED_UNICODE)),
            ];
        }

        return [
            'success' => true,
            'channel_order_no' => '',
            'pay_url' => $result['code_url'] ?? '',
            'qr_code' => $result['code_url'] ?? '',
            'error' => '',
        ];
    }

    private function createH5Order(BuilderChainable $instance, array $orderData, array $params): array
    {
        $orderData['scene_info'] = [
            'payer_client_ip' => $params['client_ip'] ?? '127.0.0.1',
            'h5_info' => [
                'type' => 'Wap',
            ],
        ];

        $response = $instance->chain('v3/pay/transactions/h5')
            ->post(['json' => $orderData]);

        $result = json_decode($response->getBody()->getContents(), true);

        Log::info('WechatGateway: H5 API 响应', [
            'http_status' => $response->getStatusCode(),
            'has_h5_url' => !empty($result['h5_url']),
        ]);

        if (isset($result['code']) && $result['code'] !== 'SUCCESS') {
            Log::error('WechatGateway: H5 下单失败', [
                'code' => $result['code'] ?? '',
                'message' => $result['message'] ?? '',
            ]);
            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => '微信H5支付错误: [' . ($result['code'] ?? '') . '] ' . ($result['message'] ?? json_encode($result, JSON_UNESCAPED_UNICODE)),
            ];
        }

        return [
            'success' => true,
            'channel_order_no' => '',
            'pay_url' => $result['h5_url'] ?? '',
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function createJsapiOrder(BuilderChainable $instance, array $orderData, array $params): array
    {
        $orderData['payer'] = [
            'openid' => $params['openid'] ?? '',
        ];

        $response = $instance->chain('v3/pay/transactions/jsapi')
            ->post(['json' => $orderData]);

        $result = json_decode($response->getBody()->getContents(), true);

        Log::info('WechatGateway: JSAPI API 响应', [
            'http_status' => $response->getStatusCode(),
            'has_prepay_id' => !empty($result['prepay_id']),
        ]);

        if (isset($result['code']) && $result['code'] !== 'SUCCESS') {
            Log::error('WechatGateway: JSAPI 下单失败', [
                'code' => $result['code'] ?? '',
                'message' => $result['message'] ?? '',
            ]);
            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => '微信JSAPI支付错误: [' . ($result['code'] ?? '') . '] ' . ($result['message'] ?? json_encode($result, JSON_UNESCAPED_UNICODE)),
            ];
        }

        return [
            'success' => true,
            'channel_order_no' => '',
            'pay_url' => $result['prepay_id'] ?? '',
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function createAppOrder(BuilderChainable $instance, array $orderData): array
    {
        $response = $instance->chain('v3/pay/transactions/app')
            ->post(['json' => $orderData]);

        $result = json_decode($response->getBody()->getContents(), true);

        Log::info('WechatGateway: APP API 响应', [
            'http_status' => $response->getStatusCode(),
            'has_prepay_id' => !empty($result['prepay_id']),
        ]);

        if (isset($result['code']) && $result['code'] !== 'SUCCESS') {
            Log::error('WechatGateway: APP 下单失败', [
                'code' => $result['code'] ?? '',
                'message' => $result['message'] ?? '',
            ]);
            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => '微信APP支付错误: [' . ($result['code'] ?? '') . '] ' . ($result['message'] ?? json_encode($result, JSON_UNESCAPED_UNICODE)),
            ];
        }

        return [
            'success' => true,
            'channel_order_no' => '',
            'pay_url' => $result['prepay_id'] ?? '',
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function notifyFail(string $error): array
    {
        return [
            'success' => false,
            'order_no' => '',
            'channel_order_no' => '',
            'status' => 'pending',
            'real_amount' => null,
            'paid_at' => null,
            'error' => $error,
        ];
    }
}
