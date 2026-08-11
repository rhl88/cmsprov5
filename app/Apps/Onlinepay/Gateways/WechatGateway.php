<?php

namespace App\Apps\Onlinepay\Gateways;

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
        try {
            $instance = $this->buildClient($config);
            $payMethod = $params['pay_method'] ?? 'native';
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $orderData = [
                'appid' => $config['app_id'],
                'mchid' => $config['mch_id'],
                'out_trade_no' => $params['out_trade_no'],
                'description' => $params['subject'] ?? $params['out_trade_no'],
                'notify_url' => $params['notify_url'] ?? $config['notify_url'] ?? '',
                'amount' => [
                    'total' => $amountInFen,
                    'currency' => 'CNY',
                ],
            ];

            return match ($payMethod) {
                'native' => $this->createNativeOrder($instance, $orderData),
                'h5' => $this->createH5Order($instance, $orderData, $params),
                'jsapi' => $this->createJsapiOrder($instance, $orderData, $params),
                'app' => $this->createAppOrder($instance, $orderData),
                default => $this->createNativeOrder($instance, $orderData),
            };
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $instance = $this->buildClient($config);

            $response = $instance->chain('v3/pay/transactions/out-trade-no')
                ->chain('_out_trade_no_')
                ->get([
                    'out_trade_no' => $orderNo,
                    'query' => ['mchid' => $config['mch_id']],
                ]);

            $responseBody = $response->getBody()->getContents();
            $result = json_decode($responseBody, true);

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
            Log::error('微信支付订单查询异常', [
                'out_trade_no' => $orderNo,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'status' => 'pending', 'channel_order_no' => '', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function closeOrder(string $orderNo, array $config): array
    {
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
                Log::warning('微信支付回调缺少必要验签头', [
                    'has_signature' => ! empty($inWechatpaySignature),
                    'has_timestamp' => ! empty($inWechatpayTimestamp),
                    'has_nonce' => ! empty($inWechatpayNonce),
                ]);

                return $this->notifyFail('回调请求缺少必要的验签头信息');
            }

            $certs = $this->loadLocalCerts($config);

            if (! empty($certs) && isset($certs[$inWechatpaySerial])) {
                $verified = Rsa::verify(
                    "{$inWechatpayTimestamp}\n{$inWechatpayNonce}\n{$body}\n",
                    $inWechatpaySignature,
                    $certs[$inWechatpaySerial]
                );

                if (! $verified) {
                    return $this->notifyFail('签名验证失败');
                }
            } else {
                $refreshedCerts = $this->refreshPlatformCerts($config);
                if (! empty($refreshedCerts) && isset($refreshedCerts[$inWechatpaySerial])) {
                    $verified = Rsa::verify(
                        "{$inWechatpayTimestamp}\n{$inWechatpayNonce}\n{$body}\n",
                        $inWechatpaySignature,
                        $refreshedCerts[$inWechatpaySerial]
                    );

                    if (! $verified) {
                        return $this->notifyFail('签名验证失败');
                    }
                } else {
                    Log::warning('微信支付回调：无匹配平台证书，跳过验签', ['serial' => $inWechatpaySerial]);
                }
            }

            $data = json_decode($body, true);
            $resource = $data['resource'] ?? [];

            $ciphertext = $resource['ciphertext'] ?? '';
            if (empty($ciphertext)) {
                Log::warning('微信支付回调体无加密数据', [
                    'event_type' => $data['event_type'] ?? '',
                ]);

                return $this->notifyFail('回调体无加密数据');
            }

            $decrypted = AesGcm::decrypt(
                $ciphertext,
                $config['api_v3_key'],
                $resource['nonce'] ?? '',
                $resource['associated_data'] ?? ''
            );

            $result = json_decode($decrypted, true);

            if (! $result) {
                return $this->notifyFail('解密失败');
            }

            $eventType = $data['event_type'] ?? '';

            if ($eventType === 'MCHTRANSFER.BATCH.FINISHED') {
                return [
                    'success' => true,
                    'notify_type' => 'transfer',
                    'transfer_data' => $this->handleTransferNotify($result),
                    'error' => '',
                ];
            }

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

    /**
     * 发起商家转账到零钱（单笔）
     *
     * @param array $params 转账参数
     * @param array $config 渠道配置
     * @return array
     */
    public function transfer(array $params, array $config): array
    {
        try {
            $instance = $this->buildClient($config);

            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);
            $notifyUrl = $params['notify_url'] ?? $config['notify_url'] ?? '';

            $detail = [
                'out_detail_no' => $params['out_detail_no'],
                'transfer_amount' => $amountInFen,
                'transfer_remark' => mb_substr($params['transfer_remark'], 0, 32),
                'openid' => $params['openid'],
            ];

            if (! empty($params['user_name'])) {
                $detail['user_name'] = $params['user_name'];
            }

            $body = [
                'appid' => $params['appid'] ?? $config['app_id'],
                'out_batch_no' => $params['out_batch_no'],
                'batch_name' => mb_substr($params['batch_name'] ?? $params['transfer_remark'], 0, 32),
                'batch_remark' => mb_substr($params['batch_remark'] ?? $params['transfer_remark'], 0, 32),
                'total_amount' => $amountInFen,
                'total_num' => 1,
                'transfer_detail_list' => [$detail],
            ];

            if (! empty($notifyUrl)) {
                $body['notify_url'] = $notifyUrl;
            }

            $response = $instance->chain('v3/transfer/batches')
                ->post(['json' => $body]);

            $result = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'channel_batch_id' => $result['batch_id'] ?? '',
                'channel_detail_id' => '',
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_batch_id' => '', 'channel_detail_id' => '', 'error' => $e->getMessage()];
        }
    }

    /**
     * 查询转账明细单状态
     *
     * @param string $outBatchNo 商户批次单号
     * @param string $outDetailNo 商户明细单号
     * @param array $config 渠道配置
     * @return array
     */
    public function queryTransfer(string $outBatchNo, string $outDetailNo, array $config): array
    {
        try {
            $instance = $this->buildClient($config);

            $response = $instance->chain('v3/transfer/batches/out-batch-no')
                ->chain('_out_batch_no_')
                ->chain('details/out-detail-no')
                ->chain('_out_detail_no_')
                ->get([
                    'out_batch_no' => $outBatchNo,
                    'out_detail_no' => $outDetailNo,
                ]);

            $result = json_decode($response->getBody()->getContents(), true);

            $statusMap = [
                'SUCCESS' => 2,
                'FAIL' => 3,
                'PROCESSING' => 1,
                'WAIT_PAY' => 1,
                'INIT' => 1,
            ];

            return [
                'success' => true,
                'status' => $statusMap[$result['detail_status'] ?? ''] ?? 1,
                'channel_detail_id' => $result['detail_id'] ?? '',
                'fail_reason' => $result['fail_reason'] ?? '',
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 1, 'channel_detail_id' => '', 'fail_reason' => '', 'error' => $e->getMessage()];
        }
    }

    /**
     * 处理商家转账批次回调（MCHTRANSFER.BATCH.FINISHED）
     *
     * 微信批次回调解密后为扁平结构，仅含批次汇总信息，不含明细状态。
     *
     * @param array $data 解密后的回调数据
     * @return array
     */
    public function handleTransferNotify(array $data): array
    {
        try {
            $batchStatus = $data['batch_status'] ?? '';
            $successNum = (int) ($data['success_num'] ?? 0);
            $failNum = (int) ($data['fail_num'] ?? 0);

            // 批次状态映射：FINISHED 且全部成功 → 成功；全部失败 → 失败；混合 → 转账中（需查明细）
            if ($batchStatus === 'FINISHED' && $failNum === 0 && $successNum > 0) {
                $status = 2;
            } elseif ($batchStatus === 'FINISHED' && $successNum === 0 && $failNum > 0) {
                $status = 3;
            } else {
                $status = 1;
            }

            return [
                'success' => true,
                'out_batch_no' => $data['out_batch_no'] ?? '',
                'channel_batch_id' => $data['batch_id'] ?? '',
                'status' => $status,
                'success_num' => $successNum,
                'fail_num' => $failNum,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'out_batch_no' => '', 'channel_batch_id' => '', 'status' => 1, 'success_num' => 0, 'fail_num' => 0, 'error' => $e->getMessage()];
        }
    }

    private function buildClient(array $config): BuilderChainable
    {
        $privateKeyPath = storage_path($config['merchant_private_key_path']);
        $merchantPrivateKeyInstance = Rsa::from('file://' . $privateKeyPath, Rsa::KEY_TYPE_PRIVATE);

        $certs = $this->loadPlatformCerts($config);

        $factoryConfig = [
            'mchid' => $config['mch_id'],
            'serial' => $config['merchant_cert_serial_no'] ?? '',
            'privateKey' => $merchantPrivateKeyInstance,
            'certs' => $certs,
        ];

        // 根据 SSL 全局配置决定证书验证方式（与 downloadPlatformCerts 保持一致）
        $verify = $this->resolveSslVerify();
        if ($verify !== true) {
            $factoryConfig['verify'] = $verify;
        }

        $wechatpaySerial = $this->resolveWechatpaySerial($config, $certs);
        if ($wechatpaySerial) {
            $factoryConfig['headers'] = [
                'Wechatpay-Serial' => $wechatpaySerial,
            ];
        }

        return Builder::factory($factoryConfig);
    }

    /**
     * 根据 SSL 全局配置解析证书验证方式
     *
     * @return bool|string true=默认验证，false=关闭验证，string=CA 证书路径
     */
    private function resolveSslVerify()
    {
        $sslVerify = $this->getSslConfig('ssl_verify', '1');
        $sslCaPath = $this->getSslConfig('ssl_ca_path', '');

        if ($sslVerify === '0') {
            return false;  // 关闭证书验证
        }

        if ($sslCaPath !== '') {
            $caPath = storage_path($sslCaPath);
            if (file_exists($caPath)) {
                return $caPath;  // 使用 CA 证书包
            }
        }

        return true;
    }

    private function resolveWechatpaySerial(array $config, array $certs): string
    {
        if (! empty($config['wechat_public_key_id']) && isset($certs[$config['wechat_public_key_id']])) {
            return $config['wechat_public_key_id'];
        }

        $certSerials = array_filter(array_keys($certs), function ($key) {
            return ! str_starts_with($key, 'PUB_KEY_ID_');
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
                        Log::info('微信支付平台证书已过期，跳过', [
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
                    Log::error('微信支付平台证书处理失败', ['file' => $certFile, 'error' => $e->getMessage()]);
                }
            }
        }

        if (! empty($config['wechat_public_key_id']) && ! empty($config['wechat_public_key_path'])) {
            try {
                $publicKeyPath = storage_path($config['wechat_public_key_path']);
                if (file_exists($publicKeyPath)) {
                    $publicKeyContent = file_get_contents($publicKeyPath);
                    if (strpos($publicKeyContent, 'BEGIN CERTIFICATE') !== false) {
                        Log::error('微信支付公钥文件格式错误：该文件是平台证书而非公钥，请下载微信支付公钥文件', [
                            'path' => $config['wechat_public_key_path'],
                            'hint' => '微信支付公钥文件应以 -----BEGIN PUBLIC KEY----- 开头，而非 -----BEGIN CERTIFICATE-----',
                        ]);
                    } else {
                        $publicKeyInstance = Rsa::from('file://' . $publicKeyPath, Rsa::KEY_TYPE_PUBLIC);
                        $certs[$config['wechat_public_key_id']] = $publicKeyInstance;
                    }
                } else {
                    Log::error('微信支付公钥文件不存在', ['path' => $publicKeyPath]);
                }
            } catch (\Throwable $e) {
                Log::error('微信支付公钥加载失败', ['path' => $config['wechat_public_key_path'] ?? '', 'error' => $e->getMessage()]);
            }
        }

        return $certs;
    }

    private function refreshPlatformCerts(array $config): array
    {
        $certDir = storage_path('certs/wechat');
        $merchantSerial = strtoupper($config['merchant_cert_serial_no'] ?? '');

        $lockFile = $certDir . '/.last_refresh';
        $lastRefresh = file_exists($lockFile) ? (int) file_get_contents($lockFile) : 0;
        if (time() - $lastRefresh < 300) {
            Log::info('微信支付证书刷新频率限制，跳过', ['last_refresh' => date('Y-m-d H:i:s', $lastRefresh)]);
            return $this->loadLocalCerts($config);
        }

        try {
            $downloadedCerts = $this->downloadPlatformCerts($config, $certDir, $merchantSerial);

            if (! is_dir($certDir)) {
                mkdir($certDir, 0755, true);
            }
            file_put_contents($lockFile, (string) time());

            $localCerts = $this->loadLocalCerts($config);
            return array_merge($downloadedCerts, $localCerts);
        } catch (\Throwable $e) {
            Log::error('微信支付证书刷新失败', ['error' => $e->getMessage()]);
            return $this->loadLocalCerts($config);
        }
    }

    private function downloadPlatformCerts(array $config, string $certDir, string $merchantSerial): array
    {
        if (! is_dir($certDir)) {
            mkdir($certDir, 0755, true);
        }

        $lockPath = $certDir . '/.download.lock';
        $lockHandle = fopen($lockPath, 'w');
        if (! flock($lockHandle, LOCK_EX | LOCK_NB)) {
            flock($lockHandle, LOCK_SH);
            fclose($lockHandle);
            return $this->loadLocalCerts($config);
        }

        try {
            $privateKeyPath = storage_path($config['merchant_private_key_path']);
            $merchantPrivateKeyInstance = Rsa::from('file://' . $privateKeyPath, Rsa::KEY_TYPE_PRIVATE);

            // 根据 SSL 全局配置决定证书验证方式
            $verify = $this->resolveSslVerify();

            $client = new Client([
                'base_uri' => 'https://api.mch.weixin.qq.com/',
                'verify' => $verify,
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

            if (! isset($data['data']) || empty($data['data'])) {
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
                if (! $certInfo || $certInfo['validTo_time_t'] < time()) {
                    Log::warning('微信支付下载的平台证书已过期，跳过', ['serial' => $serialNo]);
                    continue;
                }

                $savePath = $certDir . '/wechatpay_' . $serialNo . '.pem';
                file_put_contents($savePath, $certContent);

                $platformPublicKeyInstance = Rsa::from($certContent, Rsa::KEY_TYPE_PUBLIC);
                $certs[$serialNo] = $platformPublicKeyInstance;
            }

            $this->cleanupExpiredCerts($certDir);

            if (! empty($certs)) {
                Log::info('微信支付平台证书自动下载成功', ['count' => count($certs)]);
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

    /**
     * 读取 SSL 全局配置项
     *
     * @param string $key 配置键名（不含前缀）
     * @param string $default 默认值
     * @return string
     */
    private function getSslConfig(string $key, string $default = ''): string
    {
        $item = \App\Models\ConfigItem::where('code', 'app_onlinepay_' . $key)->first();
        return $item ? (string) $item->value : $default;
    }

    private function cleanupExpiredCerts(string $certDir): void
    {
        $certFiles = glob($certDir . '/wechatpay_*.pem');
        if (! $certFiles) {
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
                    Log::info('微信支付过期平台证书已清理', ['file' => basename($certFile)]);
                }
            } catch (\Throwable $e) {
                Log::warning('微信支付清理证书文件失败', ['file' => basename($certFile), 'error' => $e->getMessage()]);
            }
        }
    }

    private function createNativeOrder(BuilderChainable $instance, array $orderData): array
    {
        $response = $instance->chain('v3/pay/transactions/native')
            ->post(['json' => $orderData]);

        $result = json_decode($response->getBody()->getContents(), true);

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
