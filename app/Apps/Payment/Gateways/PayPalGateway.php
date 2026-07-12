<?php

namespace App\Apps\Payment\Gateways;

use PayPal\Api\Amount;
use PayPal\Api\Item;
use PayPal\Api\ItemList;
use PayPal\Api\Payer;
use PayPal\Api\Payment;
use PayPal\Api\RedirectUrls;
use PayPal\Api\RefundRequest;
use PayPal\Api\Sale;
use PayPal\Auth\OAuthTokenCredential;
use PayPal\Rest\ApiContext;

class PayPalGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'paypal';
    }

    public function getChannelName(): string
    {
        return 'PayPal';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $apiContext = $this->buildApiContext($config);

            $payer = new Payer();
            $payer->setPaymentMethod('paypal');

            $amount = new Amount();
            $amount->setCurrency($params['currency'] ?? 'USD')
                ->setTotal((string) $params['amount']);

            $item = new Item();
            $item->setName($params['subject'] ?? $params['order_no'])
                ->setCurrency($params['currency'] ?? 'USD')
                ->setQuantity(1)
                ->setPrice((string) $params['amount']);

            $itemList = new ItemList();
            $itemList->setItems([$item]);

            $redirectUrls = new RedirectUrls();
            $redirectUrls->setReturnUrl($params['callback_url'] ?? '')
                ->setCancelUrl($params['callback_url'] ?? '');

            $payment = new Payment();
            $payment->setIntent('sale')
                ->setPayer($payer)
                ->setRedirectUrls($redirectUrls)
                ->setTransactions([
                    (new \PayPal\Api\Transaction())
                        ->setAmount($amount)
                        ->setItemList($itemList)
                        ->setDescription($params['subject'] ?? $params['order_no'])
                        ->setInvoiceNumber($params['order_no']),
                ]);

            $payment->create($apiContext);

            $approvalUrl = '';
            foreach ($payment->getLinks() as $link) {
                if ($link->getRel() === 'approval_url') {
                    $approvalUrl = $link->getHref();
                    break;
                }
            }

            return [
                'success' => true,
                'channel_order_no' => $payment->getId(),
                'pay_url' => $approvalUrl,
                'qr_code' => '',
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $apiContext = $this->buildApiContext($config);

            $payment = Payment::get($orderNo, $apiContext);

            $statusMap = [
                'created' => 'pending',
                'approved' => 'paid',
                'failed' => 'closed',
            ];

            $status = $statusMap[$payment->getState()] ?? 'pending';

            $realAmount = null;
            $paidAt = null;

            $transactions = $payment->getTransactions();
            if ($transactions) {
                $transaction = $transactions[0];
                $relatedResources = $transaction->getRelatedResources();
                if ($relatedResources) {
                    $sale = $relatedResources[0]->getSale();
                    if ($sale) {
                        $realAmount = $sale->getAmount()->getTotal();
                        $paidAt = $sale->getCreateTime();
                    }
                }
            }

            return [
                'success' => true,
                'status' => $status,
                'real_amount' => $realAmount,
                'paid_at' => $paidAt,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function refund(array $params, array $config): array
    {
        try {
            $apiContext = $this->buildApiContext($config);

            $saleId = $params['channel_order_no'] ?? '';
            $sale = Sale::get($saleId, $apiContext);

            $refundRequest = new RefundRequest();
            $refundRequest->setAmount((new Amount())
                ->setCurrency($params['currency'] ?? 'USD')
                ->setTotal((string) $params['refund_amount']));

            $refund = $sale->refundSale($refundRequest, $apiContext);

            return [
                'success' => $refund->getState() === 'completed',
                'channel_refund_no' => $refund->getId(),
                'error' => $refund->getState() !== 'completed' ? '退款失败' : '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            $apiContext = $this->buildApiContext($config);

            $data = json_decode($body, true);

            if (!$data) {
                return $this->notifyFail('无效的通知数据');
            }

            $eventType = $data['event_type'] ?? '';
            $resource = $data['resource'] ?? [];

            $statusMap = [
                'PAYMENT.SALE.COMPLETED' => 'paid',
                'PAYMENT.SALE.DENIED' => 'closed',
                'PAYMENT.SALE.REFUNDED' => 'refunded',
            ];

            $status = $statusMap[$eventType] ?? 'pending';

            return [
                'success' => true,
                'order_no' => $resource['invoice_number'] ?? '',
                'channel_order_no' => $resource['id'] ?? '',
                'status' => $status,
                'real_amount' => $resource['amount']['total'] ?? null,
                'paid_at' => $resource['create_time'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return $this->notifyFail($e->getMessage());
        }
    }

    private function buildApiContext(array $config): ApiContext
    {
        $apiContext = new ApiContext(
            new OAuthTokenCredential($config['client_id'], $config['client_secret'])
        );

        $apiContext->setConfig([
            'mode' => ($config['sandbox'] ?? false) ? 'sandbox' : 'live',
            'log.LogEnabled' => false,
        ]);

        return $apiContext;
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
