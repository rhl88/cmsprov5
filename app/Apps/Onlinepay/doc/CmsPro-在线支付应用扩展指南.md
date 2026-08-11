# CmsPro 在线支付应用扩展指南

> 版本：1.0 | 更新日期：2026-05-30
> 适用应用：Onlinepay v1.0.0+

---

## 一、概述

本文档面向 CmsPro 应用开发者，说明如何在自定义应用中调用 **Onlinepay（在线支付）** 应用的 Service 层方法和事件监听机制，实现创建支付订单、查询订单状态、发起退款、监听支付回调等功能。

**核心原则**：扩展接口通过 Service 层内部调用，不暴露 HTTP 端点，防止模拟提交攻击。外部系统对接使用带签名验证的 API 接口。

---

## 二、PayService — 支付订单服务

### 2.1 服务类

```php
use App\Apps\Onlinepay\Services\PayService;
```

### 2.2 公开方法

#### createOrder() — 创建支付订单

```php
public function createOrder(array $data): array
```

| 参数（$data 键名） | 类型 | 必填 | 说明 |
|------|------|------|------|
| out_trade_no | string | 是 | 商户订单号，需在应用内唯一，最大 128 字符 |
| channel | string | 是 | 支付渠道：`wechat` / `alipay` / `qqpay` / `unionpay` |
| pay_method | string | 是 | 支付方式：`native` / `h5` / `jsapi` / `app` / `page` / `wap` / `facetoface` |
| subject | string | 是 | 订单标题，最大 255 字符 |
| amount | float | 是 | 订单金额，最小 0.01 |
| body | string | 否 | 订单描述 |
| notify_url | string | 否 | 异步通知地址，支付成功后回调此 URL |
| callback_url | string | 否 | 同步跳转地址，支付完成后前端跳转 |
| client_ip | string | 否 | 客户端 IP |
| openid | string | 否 | 用户 openid（jsapi 支付必填） |
| user_id | int | 否 | 关联用户 ID |
| user_type | string | 否 | 用户类型：`admin` / `user` |
| type | string | 否 | 订单类型：`payment`（默认，普通支付）/ `recharge`（充值，支付成功后自动充值到 Finance 资金账户） |

**返回值**：

```php
// 成功
['success' => true, 'order_no' => 'ONL202605301430000001', 'pay_url' => 'https://...', 'qr_code' => 'https://...']

// 失败
['success' => false, 'message' => '支付渠道未配置或未启用']
```

| 返回字段 | 类型 | 说明 |
|----------|------|------|
| success | bool | 是否成功 |
| order_no | string | 系统订单号 |
| pay_url | string | 支付链接（h5/page/wap 方式） |
| qr_code | string | 二维码内容（native 方式） |
| message | string | 失败时的错误信息 |

**幂等性**：若 `out_trade_no` 对应的订单已存在，直接返回已有订单信息，不会重复创建。

#### queryOrder() — 查询订单

```php
public function queryOrder(string $orderNo): array
```

| 参数 | 类型 | 说明 |
|------|------|------|
| orderNo | string | 系统订单号或商户订单号 |

**返回值**：

```php
['success' => true, 'order' => [
    'order_no' => 'ONL202605301430000001',
    'out_trade_no' => 'MYAPP_001',
    'channel' => 'wechat',
    'amount' => 100.00,
    'real_amount' => 100.00,
    'pay_method' => 'native',
    'status' => 1,
    'paid_at' => '2026-05-30 14:30:15',
    'create_time' => '2026-05-30 14:30:00',
]]
```

订单状态值：

| status 值 | 说明 |
|-----------|------|
| 0 | 待支付 |
| 1 | 已支付 |
| 2 | 已关闭 |
| 3 | 已退款 |
| 4 | 部分退款 |

#### closeOrder() — 关闭订单

```php
public function closeOrder(string $orderNo): array
```

| 参数 | 类型 | 说明 |
|------|------|------|
| orderNo | string | 系统订单号 |

仅可关闭状态为「待支付」（status=0）的订单。关闭时会同步向支付渠道发起关单请求，渠道关单失败不影响本地状态变更。

**返回值**：

```php
['success' => true, 'message' => '订单已关闭']
```

#### getChannelConfig() — 获取渠道配置

```php
public function getChannelConfig(string $channel): ?array
```

| 参数 | 类型 | 说明 |
|------|------|------|
| channel | string | 支付渠道代码 |

返回指定渠道的配置数组，渠道未启用时返回 `null`。可用于在调用前检查渠道是否可用。

### 2.3 调用示例

#### 在其他应用的 Service 中调用

```php
<?php

namespace App\Apps\MyApp\Services;

use App\Apps\Onlinepay\Services\PayService;

class OrderService
{
    protected $payService;

    public function __construct(PayService $payService)
    {
        $this->payService = $payService;
    }

    public function createPaymentOrder(int $userId, float $amount, string $orderNo): array
    {
        $result = $this->payService->createOrder([
            'out_trade_no' => $orderNo,
            'channel' => 'wechat',
            'pay_method' => 'native',
            'subject' => '商品购买',
            'amount' => $amount,
            'user_id' => $userId,
            'user_type' => 'user',
            'type' => 'payment',
            'notify_url' => url('/api/myapp/pay-notify'),
            'callback_url' => url('/myapp/order/result'),
        ]);

        if (!$result['success']) {
            throw new \RuntimeException($result['message'] ?? '创建支付订单失败');
        }

        return $result;
    }
}
```

#### 通过 app() 容器调用

```php
$payService = app(\App\Apps\Onlinepay\Services\PayService::class);

$result = $payService->queryOrder('ONL202605301430000001');

if ($result['success'] && $result['order']['status'] === 1) {
    // 订单已支付
}
```

---

## 三、RefundService — 退款服务

### 3.1 服务类

```php
use App\Apps\Onlinepay\Services\RefundService;
```

### 3.2 公开方法

#### createRefund() — 创建退款

```php
public function createRefund(array $data): array
```

| 参数（$data 键名） | 类型 | 必填 | 说明 |
|------|------|------|------|
| order_id | int | 是 | 原订单 ID（PayOrder 的主键 id） |
| refund_amount | float | 是 | 退款金额，最小 0.01，不可超过可退余额 |
| reason | string | 否 | 退款原因，最大 500 字符 |
| out_refund_no | string | 否 | 商户退款号，最大 128 字符 |

**退款规则**：
- 仅状态为「已支付」（1）或「部分退款」（4）的订单可退款
- 退款金额不可超过订单可退余额（实付金额 - 已退金额）
- 退款会同步向支付渠道发起退款请求

**返回值**：

```php
// 成功
['success' => true, 'refund_no' => 'RFD202605301435000001', 'message' => '退款申请已提交']

// 失败
['success' => false, 'refund_no' => 'RFD202605301435000001', 'message' => '退款金额超出可退余额']
```

退款状态值：

| status 值 | 说明 |
|-----------|------|
| 0 | 待处理 |
| 1 | 退款中 |
| 2 | 已退款 |
| 3 | 退款失败 |

#### queryRefund() — 查询退款

```php
public function queryRefund(string $refundNo): array
```

| 参数 | 类型 | 说明 |
|------|------|------|
| refundNo | string | 系统退款号 |

**返回值**：

```php
['success' => true, 'refund' => [
    'refund_no' => 'RFD202605301435000001',
    'order_id' => 1,
    'channel' => 'wechat',
    'refund_amount' => 50.00,
    'total_amount' => 100.00,
    'reason' => '商品退货',
    'status' => 2,
    'refunded_at' => '2026-05-30 14:35:20',
    'create_time' => '2026-05-30 14:35:00',
]]
```

### 3.3 调用示例

```php
<?php

namespace App\Apps\MyApp\Services;

use App\Apps\Onlinepay\Services\RefundService;
use App\Apps\Onlinepay\Models\PayOrder;

class RefundService
{
    protected $onlinepayRefundService;

    public function __construct(RefundService $onlinepayRefundService)
    {
        $this->onlinepayRefundService = $onlinepayRefundService;
    }

    public function refundOrder(string $orderNo, float $amount, string $reason): array
    {
        $order = PayOrder::where('order_no', $orderNo)->first();

        if (!$order) {
            throw new \RuntimeException('订单不存在');
        }

        return $this->onlinepayRefundService->createRefund([
            'order_id' => $order->id,
            'refund_amount' => $amount,
            'reason' => $reason,
        ]);
    }
}
```

---

## 四、事件监听

Onlinepay 在关键业务节点派发 Laravel 事件，其他应用可通过监听这些事件实现业务联动。

### 4.1 事件列表

| 事件类 | 触发时机 | 携带数据 |
|--------|----------|----------|
| `OrderPaid` | 订单支付成功 | `$order`（PayOrder 实例） |
| `OrderClosed` | 订单被关闭 | `$order`（PayOrder 实例） |
| `RefundCompleted` | 退款完成 | `$refund`（PayRefund 实例） |

### 4.2 事件类引用

```php
use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\Onlinepay\Events\OrderClosed;
use App\Apps\Onlinepay\Events\RefundCompleted;
```

### 4.3 内置监听器

Onlinepay 已注册以下内置监听器，无需重复实现：

| 事件 | 监听器 | 功能 |
|------|--------|------|
| OrderPaid | RechargeToFinance | 充值类型订单支付成功后，自动充值到 Finance 资金账户 |
| OrderPaid | SendPaymentNotification | 支付成功后向 `notify_url` 发送异步通知 |
| OrderPaid | UpdateDailyStatistics | 支付成功后更新日统计数据 |
| RefundCompleted | RefundDeductFinance | 充值类型订单退款后，自动从 Finance 资金账户扣减 |

### 4.4 自定义监听器示例

#### 监听支付成功事件

```php
<?php

namespace App\Apps\MyApp\Listeners;

use App\Apps\Onlinepay\Events\OrderPaid;

class HandlePaymentSuccess
{
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        if ($order->type !== 'payment') {
            return;
        }

        // 根据商户订单号找到业务订单，更新状态
        $myOrder = \App\Apps\MyApp\Models\Order::where('order_no', $order->out_trade_no)->first();

        if ($myOrder) {
            $myOrder->update(['status' => 'paid', 'paid_at' => now()]);
        }
    }
}
```

#### 在 ServiceProvider 中注册监听器

```php
use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\MyApp\Listeners\HandlePaymentSuccess;
use Illuminate\Support\Facades\Event;

Event::listen(OrderPaid::class, HandlePaymentSuccess::class);
```

### 4.5 PayOrder 模型可用属性

在事件监听器中，可通过 `$event->order` 访问以下属性：

| 属性 | 类型 | 说明 |
|------|------|------|
| id | int | 订单主键 |
| order_no | string | 系统订单号 |
| out_trade_no | string | 商户订单号 |
| channel | string | 支付渠道 |
| pay_method | string | 支付方式 |
| subject | string | 订单标题 |
| body | string | 订单描述 |
| amount | float | 订单金额 |
| real_amount | float | 实付金额 |
| status | int | 订单状态 |
| user_id | int | 关联用户 ID |
| user_type | string | 用户类型 |
| type | string | 订单类型：`payment` / `recharge` |
| paid_at | string | 支付完成时间 |
| notify_url | string | 异步通知地址 |
| callback_url | string | 同步跳转地址 |
| refundable_amount | string | 可退金额（虚拟属性，通过 append 获取） |

---

## 五、支付网关扩展

Onlinepay 支持自定义支付网关，可通过 `GatewayFactory` 注册新的支付渠道。

### 5.1 网关接口

```php
use App\Apps\Onlinepay\Gateways\GatewayInterface;
use App\Apps\Onlinepay\Gateways\AbstractGateway;
```

`GatewayInterface` 定义了网关必须实现的方法：

| 方法 | 说明 |
|------|------|
| getChannelCode() | 返回渠道代码，如 `wechat` |
| getChannelName() | 返回渠道名称，如 `微信支付` |
| createOrder(array $params, array $config) | 创建订单，返回 `['success' => bool, 'pay_url' => '', 'qr_code' => '']` |
| queryOrder(string $orderNo, array $config) | 查询订单 |
| closeOrder(string $orderNo, array $config) | 关闭订单 |
| refund(array $params, array $config) | 发起退款 |
| queryRefund(string $refundNo, array $config) | 查询退款 |
| handleNotify(string $body, array $headers, array $config) | 处理渠道异步回调 |

### 5.2 实现自定义网关

继承 `AbstractGateway`，只需实现必要方法，`closeOrder()` 和 `queryRefund()` 已有默认实现：

```php
<?php

namespace App\Apps\MyApp\Gateways;

use App\Apps\Onlinepay\Gateways\AbstractGateway;

class MyPayGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'mypay';
    }

    public function getChannelName(): string
    {
        return '我的支付';
    }

    public function createOrder(array $params, array $config): array
    {
        // 调用第三方支付 API 创建订单
        // 返回 ['success' => true, 'pay_url' => '...', 'qr_code' => '...']
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        // 查询订单状态
    }

    public function refund(array $params, array $config): array
    {
        // 发起退款
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        // 解析并验签渠道回调
        // 返回 ['success' => bool, 'order_no' => '', 'real_amount' => 0, 'channel_order_no' => '']
    }
}
```

### 5.3 注册网关

在应用的 ServiceProvider 的 `boot()` 方法中注册：

```php
use App\Apps\Onlinepay\Gateways\GatewayFactory;
use App\Apps\MyApp\Gateways\MyPayGateway;

public function boot(): void
{
    GatewayFactory::register('mypay', MyPayGateway::class);
}
```

注册后，`mypay` 即可作为 `channel` 参数传入 `createOrder()`。

### 5.4 内置网关

| 渠道代码 | 网关类 | 说明 |
|----------|--------|------|
| wechat | WechatGateway | 微信支付 |
| alipay | AlipayGateway | 支付宝 |
| qqpay | QQPayGateway | QQ 钱包 |
| unionpay | UnionPayGateway | 银联支付 |

---

## 六、Hook 扩展点

Onlinepay 通过 HookManager 注册了以下扩展点，其他应用可挂载自定义逻辑：

| Hook 名称 | 类型 | 说明 | 参数 |
|-----------|------|------|------|
| `onlinepay.order_created` | Action | 订单创建后触发 | `$order`（PayOrder 实例） |
| `onlinepay.order_paid` | Action | 订单支付成功后触发 | `$order`（PayOrder 实例） |

### 6.1 注册 Hook 监听

```php
use App\Services\HookManager;

$hookManager = app(HookManager::class);

$hookManager->registerAction('onlinepay.order_paid', function ($order) {
    // 自定义逻辑
}, 10, 'myapp');
```

---

## 七、外部 API 接口

除 Service 层内部调用外，Onlinepay 还提供了带签名验证的外部 API 接口，供外部系统或前端直接调用。

### 7.1 接口基础信息

- **基础路径**：`/api/onlinepay/v1`
- **签名方式**：HMAC-SHA256
- **中间件**：`VerifyPaySign`（所有业务接口均需签名验证，回调通知接口除外）

### 7.2 签名规则

请求需在 HTTP Header 中携带以下参数：

| Header | 说明 |
|--------|------|
| X-Pay-Key | API Key 标识 |
| X-Pay-Timestamp | 请求时间戳（秒），与服务器时间差不超过 300 秒 |
| X-Pay-Sign | 签名值 |

**签名算法**：

```php
$sign = hash_hmac('sha256', $timestamp . $requestBody, $apiSecret);
```

其中 `$apiSecret` 为后台「支付设置 → API签名密钥」中配置的值。

### 7.3 接口列表

#### 创建订单

- **POST** `/api/onlinepay/v1/pay/create`

请求参数同 `PayService::createOrder()` 的 `$data` 参数。

#### 查询订单

- **GET** `/api/onlinepay/v1/pay/query?order_no={orderNo}`

#### 关闭订单

- **POST** `/api/onlinepay/v1/pay/close`

请求体：`{"order_no": "ONL202605301430000001"}`

#### 创建退款

- **POST** `/api/onlinepay/v1/refund/create`

请求参数同 `RefundService::createRefund()` 的 `$data` 参数。

#### 查询退款

- **GET** `/api/onlinepay/v1/refund/query?refund_no={refundNo}`

#### 渠道回调通知

- **POST** `/api/onlinepay/v1/notify/{channel}`

此接口由支付渠道服务器回调，无需签名验证。渠道回调处理成功后，系统会派发 `OrderPaid` 事件。

### 7.4 统一响应格式

```json
{
    "code": 0,
    "message": "",
    "data": {}
}
```

| 字段 | 说明 |
|------|------|
| code | 0 表示成功，非 0 表示失败 |
| message | 错误信息 |
| data | 业务数据 |

---

## 八、订单类型与 Finance 联动

### 8.1 订单类型

`type` 字段用于区分订单业务类型：

| type 值 | 说明 | Finance 联动 |
|---------|------|-------------|
| payment | 普通支付 | 无自动联动，由调用方自行处理 |
| recharge | 充值 | 支付成功后自动充值到 Finance 资金账户，退款后自动扣减 |

### 8.2 充值流程

当 `type` 为 `recharge` 时，支付成功后的完整流程：

1. 渠道回调 → `NotifyController::handle()` 验签并更新订单状态
2. 派发 `OrderPaid` 事件
3. `RechargeToFinance` 监听器自动调用 Finance 的 `AccountService::recharge()` 充值到用户资金账户
4. `SendPaymentNotification` 监听器向 `notify_url` 发送异步通知

### 8.3 退款联动

充值类型订单退款时，`RefundDeductFinance` 监听器会自动从 Finance 资金账户扣减对应金额。退款前请确保用户资金账户余额充足，否则会抛出「余额不足」异常。

---

## 九、异步通知机制

### 9.1 通知触发

订单支付成功后，若订单设置了 `notify_url`，`NotifyService` 会向该地址发送 HTTP POST 请求，通知内容：

```json
{
    "order_no": "ONL202605301430000001",
    "out_trade_no": "MYAPP_001",
    "channel": "wechat",
    "amount": 100.00,
    "real_amount": 100.00,
    "status": 1,
    "paid_at": "2026-05-30 14:30:15"
}
```

### 9.2 重试策略

- 最大重试次数：5 次（可通过 `ONLINEPAY_NOTIFY_MAX_RETRY` 环境变量配置）
- 重试间隔：指数退避，60s → 120s → 240s → 300s → 300s
- 判定成功：HTTP 响应状态码为 2xx

### 9.3 接收通知建议

```php
public function handleNotify(Request $request): \Illuminate\Http\Response
{
    $orderNo = $request->input('order_no');
    $status = $request->input('status');

    if ($status != 1) {
        return response('ignored', 200);
    }

    // 幂等处理：先检查订单是否已处理
    $order = MyOrder::where('pay_order_no', $orderNo)->first();

    if ($order && $order->status !== 'paid') {
        $order->update(['status' => 'paid', 'paid_at' => now()]);
    }

    return response('success', 200);
}
```

---

## 十、配置项参考

Onlinepay 的配置通过 `ConfigItem` 管理，在后台「应用设置 → 在线支付」中配置。以下为配置项代码与说明：

### 10.1 渠道配置

| 配置项代码 | 说明 |
|-----------|------|
| app_onlinepay_wechat_enabled | 微信支付启用状态 |
| app_onlinepay_wechat_mch_id | 微信商户号 |
| app_onlinepay_wechat_app_id | 微信应用 ID |
| app_onlinepay_wechat_api_v3_key | 微信 APIv3 密钥 |
| app_onlinepay_wechat_merchant_cert_serial_no | 微信商户证书序列号 |
| app_onlinepay_wechat_merchant_private_key_path | 微信商户私钥路径 |
| app_onlinepay_wechat_platform_cert_path | 微信平台证书路径 |
| app_onlinepay_wechat_public_key_id | 微信支付公钥 ID |
| app_onlinepay_wechat_public_key_path | 微信支付公钥路径 |
| app_onlinepay_wechat_notify_url | 微信回调地址 |
| app_onlinepay_alipay_enabled | 支付宝启用状态 |
| app_onlinepay_alipay_app_id | 支付宝应用 ID |
| app_onlinepay_alipay_merchant_private_key | 支付宝应用私钥 |
| app_onlinepay_alipay_public_key | 支付宝公钥 |
| app_onlinepay_alipay_notify_url | 支付宝异步通知地址 |
| app_onlinepay_alipay_return_url | 支付宝同步跳转地址 |
| app_onlinepay_alipay_sandbox | 支付宝沙箱模式 |
| app_onlinepay_qqpay_enabled | QQ 钱包启用状态 |
| app_onlinepay_qqpay_app_id | QQ 钱包应用 ID |
| app_onlinepay_qqpay_mch_id | QQ 钱包商户号 |
| app_onlinepay_qqpay_api_key | QQ 钱包 API 密钥 |
| app_onlinepay_qqpay_op_user_passwd | QQ 钱包操作员密码 |
| app_onlinepay_qqpay_notify_url | QQ 钱包回调地址 |
| app_onlinepay_unionpay_enabled | 银联启用状态 |
| app_onlinepay_unionpay_mer_id | 银联商户号 |
| app_onlinepay_unionpay_cert_id | 银联证书 ID |
| app_onlinepay_unionpay_private_key_path | 银联签名私钥路径 |
| app_onlinepay_unionpay_public_key_path | 银联验签公钥路径 |
| app_onlinepay_unionpay_notify_url | 银联异步通知地址 |
| app_onlinepay_unionpay_front_url | 银联前台跳转地址 |
| app_onlinepay_unionpay_sandbox | 银联沙箱模式 |

### 10.2 通用设置

| 配置项代码 | 说明 | 默认值 |
|-----------|------|--------|
| app_onlinepay_order_prefix | 订单号前缀 | ONL |
| app_onlinepay_order_timeout | 订单超时时间（分钟） | 30 |
| app_onlinepay_notify_max_retry | 通知最大重试次数 | 5 |
| app_onlinepay_user_refund_enabled | 允许用户申请退款 | 0 |
| app_onlinepay_api_secret | API 签名密钥 | — |
| app_onlinepay_ssl_verify | SSL 证书验证开关 | 1 |
| app_onlinepay_ssl_ca_path | CA 证书路径（相对于 storage） | — |

### 10.3 环境变量

| 变量名 | 说明 | 默认值 |
|--------|------|--------|
| ONLINEPAY_ORDER_PREFIX | 订单号前缀 | ONL |
| ONLINEPAY_ORDER_TIMEOUT | 订单超时时间（分钟） | 30 |
| ONLINEPAY_NOTIFY_MAX_RETRY | 通知最大重试次数 | 5 |

---

## 十一、注意事项

### 11.1 前置检查

调用 Onlinepay 扩展接口前，建议先检查应用是否已安装并启用：

```php
use App\Models\AppModel;
use App\Enums\AppStatus;

$onlinepayApp = AppModel::where('app_id', 'onlinepay')->first();
if (!$onlinepayApp || $onlinepayApp->status !== AppStatus::ENABLED) {
    throw new \RuntimeException('在线支付应用未安装或未启用');
}
```

### 11.2 渠道可用性检查

创建订单前，建议检查目标渠道是否已启用：

```php
$channelConfig = app(PayService::class)->getChannelConfig('wechat');
if (!$channelConfig) {
    throw new \RuntimeException('微信支付渠道未配置或未启用');
}
```

### 11.3 订单超时

订单创建后，默认 30 分钟未支付自动关闭（由 `onlinepay:close-expired` 定时任务每分钟执行一次）。超时时间可通过 `ONLINEPAY_ORDER_TIMEOUT` 环境变量或后台设置调整。

### 11.4 事务处理

`PayService::createOrder()` 内部未使用数据库事务（因涉及渠道 API 调用）。如果你的业务逻辑需要保证订单创建与业务数据的一致性，需在外层包裹事务：

```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () use ($userId, $amount) {
    $myOrder = MyOrder::create([...]);

    $result = $this->payService->createOrder([
        'out_trade_no' => $myOrder->order_no,
        // ...
    ]);

    if (!$result['success']) {
        throw new \RuntimeException($result['message']);
    }

    $myOrder->update(['pay_order_no' => $result['order_no']]);
});
```

**注意**：`createOrder()` 内部会调用支付渠道 API，网络请求不宜放在长事务中。建议先创建业务订单，再调用 `createOrder()`，最后更新关联关系。

### 11.5 并发安全

渠道回调处理使用 `Cache::add()` 实现幂等性，防止同一笔支付回调被重复处理。同一订单号的回调在 300 秒内仅处理一次。

### 11.6 错误处理

| 异常/错误 | 触发条件 | 处理建议 |
|-----------|----------|----------|
| 返回 `success=false` | 渠道未配置、下单失败等 | 检查 `message` 字段，根据具体错误处理 |
| `InvalidArgumentException` | 不支持的支付渠道 | 检查 channel 参数是否正确 |
| `RuntimeException('余额不足')` | 充值订单退款时 Finance 账户余额不足 | 退款前检查用户 Finance 余额 |
| 渠道关单失败 | 关闭订单时渠道返回错误 | 本地状态仍会更新为已关闭，不影响业务 |

### 11.7 SSL 证书配置

微信支付请求需要验证微信服务器 SSL 证书。若报 `cURL error 60: SSL certificate problem: unable to get local issuer certificate`，说明 Web 运行环境未配置 CA 根证书。

**解决方案**（后台「支付设置 → 全局设置」）：

1. **下载 CA 证书**：点击「下载CA证书」，系统自动从 `https://curl.se/ca/cacert.pem` 下载到 `storage/app/onlinepay/certs/cacert.pem` 并自动配置 `ssl_ca_path`。
2. **关闭证书验证**（不推荐）：将「SSL证书验证」开关关闭，微信支付请求将跳过证书验证。存在安全风险，仅建议临时排查使用。
3. **手动配置 php.ini**：在 Web 运行环境（PHP-FPM）的 php.ini 中设置 `curl.cainfo` 和 `openssl.cafile` 指向 CA 证书文件，然后重启 PHP-FPM。

### 11.8 金额精度

所有金额字段使用 `decimal(12,2)` 存储，PHP 中使用 `bcmath` 函数进行计算，避免浮点精度问题。调用时传入 `float` 类型即可，内部会转为字符串计算。

---

## 十二、数据表参考

| 表名 | 说明 |
|------|------|
| `app_onlinepay_orders` | 支付订单表 |
| `app_onlinepay_refunds` | 退款记录表 |
| `app_onlinepay_daily_stats` | 日统计表 |

### app_onlinepay_orders 主要字段

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| order_no | varchar(64) | 系统订单号（唯一） |
| out_trade_no | varchar(128) | 商户订单号 |
| channel | varchar(20) | 支付渠道 |
| pay_method | varchar(30) | 支付方式 |
| subject | varchar(255) | 订单标题 |
| body | text | 订单描述 |
| amount | decimal(12,2) | 订单金额 |
| real_amount | decimal(12,2) | 实付金额 |
| channel_order_no | varchar(128) | 渠道侧订单号 |
| pay_url | text | 支付链接 |
| notify_url | varchar(500) | 异步通知地址 |
| callback_url | varchar(500) | 同步跳转地址 |
| status | tinyint | 状态：0-待支付 1-已支付 2-已关闭 3-已退款 4-部分退款 |
| user_id | bigint | 关联用户 ID |
| user_type | varchar(50) | 用户类型 |
| type | varchar(30) | 订单类型：payment-支付 recharge-充值 |
| paid_at | timestamp | 支付完成时间 |
| expired_at | timestamp | 过期时间 |
| create_time | timestamp | 创建时间 |
| update_time | timestamp | 更新时间 |

### app_onlinepay_refunds 主要字段

| 字段 | 类型 | 说明 |
|------|------|------|
| id | bigint | 主键 |
| refund_no | varchar(64) | 系统退款号（唯一） |
| out_refund_no | varchar(128) | 商户退款号 |
| order_id | bigint | 原订单 ID |
| channel | varchar(20) | 支付渠道 |
| refund_amount | decimal(12,2) | 退款金额 |
| total_amount | decimal(12,2) | 原订单总金额 |
| reason | varchar(500) | 退款原因 |
| status | tinyint | 状态：0-待处理 1-退款中 2-已退款 3-退款失败 |
| refunded_at | timestamp | 退款完成时间 |
| create_time | timestamp | 创建时间 |
| update_time | timestamp | 更新时间 |

---

## 十三、微信转账（商家转账到零钱）

Onlinepay 支持微信支付「商家转账到零钱」，其他应用可通过 Service 层向微信用户（openid）发起转账，用于提现、返佣等场景。

### 13.1 前置条件

- 商户需在微信支付商户平台开通「商家转账」功能
- 商户需已配置 Onlinepay 微信支付渠道（商户号、应用ID、APIv3密钥、商户证书等）
- 接收方需提供微信 openid（通过公众号/小程序授权获取）

### 13.2 获取接收方 openid

Onlinepay 内置 openid 获取能力，通过 `WechatOpenidService` 提供：

```php
use App\Apps\Onlinepay\Services\WechatOpenidService;

$openidService = app(WechatOpenidService::class);

// 生成公众号网页授权跳转链接
$result = $openidService->buildOauthRedirectUrl('https://example.com/shop/auth/wechat/callback', 'state123');
// ['success' => true, 'url' => 'https://open.weixin.qq.com/connect/oauth2/authorize?...']

// 公众号网页授权：用 code 换取 openid
$result = $openidService->getOpenidByOauthCode($code);
// ['success' => true, 'openid' => 'oXXXX', 'unionid' => 'uXXXX', 'access_token' => '...', 'refresh_token' => '...']

// 小程序登录：用 code 换取 openid
$result = $openidService->getOpenidByJsCode($code);
// ['success' => true, 'openid' => 'oXXXX', 'unionid' => 'uXXXX', 'session_key' => '...']

// 用 access_token + openid 获取用户信息（昵称、头像）
$result = $openidService->getUserInfoByToken($accessToken, $openid);
// ['success' => true, 'nickname' => '张三', 'avatar' => 'https://...']
```

**注意**：公众号和小程序是不同 AppID，openid 体系互相独立。需在后台「支付设置 → 微信支付」中分别配置公众号 AppID/AppSecret 和小程序 AppID/AppSecret。公众号网页授权需在公众号后台配置网页授权域名。转账时使用的 openid 必须与支付绑定的 AppID 对应。

其他应用也可自行提供 openid（例如通过 Unilogin 或小程序登录已获取并存库），直接传入 `createTransfer()`。

### 13.3 发起转账

```php
use App\Apps\Onlinepay\Services\TransferService;

$transferService = app(TransferService::class);

$result = $transferService->createTransfer([
    'openid'          => 'oXXXX',          // 必填，收款用户 openid
    'amount'          => 100.00,           // 必填，转账金额（元）
    'transfer_remark' => '提现',           // 必填，转账备注（最多32字符）
    'user_name'       => '张三',           // 可选，收款用户姓名（用于校验）
    'out_batch_no'    => 'BATCH_001',      // 可选，商户批次单号，默认自动生成
    'out_detail_no'   => 'DETAIL_001',     // 可选，商户明细单号，默认自动生成
]);
```

**返回值**：

```php
// 成功
['success' => true, 'transfer_no' => 'TRF202608111430000001', 'status' => 1, 'message' => '转账已发起']

// 失败
['success' => false, 'transfer_no' => '', 'status' => 0, 'message' => '微信支付渠道未配置或未启用']
```

**幂等性**：若 `out_batch_no` 对应的转账记录已存在，直接返回已有记录，不重复发起。

### 13.4 查询转账

```php
$result = $transferService->queryTransfer('TRF202608111430000001');
// 或传商户批次单号
$result = $transferService->queryTransfer('BATCH_001');
```

**返回值**：

```php
['success' => true, 'transfer' => Transfer 实例, 'message' => 'ok']
```

`$transfer` 为 `App\Apps\Onlinepay\Models\Transfer` 实例，主要属性：

| 属性 | 说明 |
|------|------|
| transfer_no | 系统转账单号 |
| out_batch_no | 商户批次单号 |
| out_detail_no | 商户明细单号 |
| openid | 收款用户 openid |
| amount | 转账金额 |
| status | 状态：0-待处理 1-转账中 2-成功 3-失败 |
| fail_reason | 失败原因 |
| success_time | 成功时间 |
| create_time | 创建时间 |

转账状态值：

| status 值 | 说明 |
|-----------|------|
| 0 | 待处理 |
| 1 | 转账中 |
| 2 | 成功 |
| 3 | 失败 |

### 13.5 监听转账结果

转账完成后派发 `TransferCompleted` 事件，携带 `$transfer`（Transfer 实例）：

```php
use App\Apps\Onlinepay\Events\TransferCompleted;

Event::listen(TransferCompleted::class, function (TransferCompleted $event) {
    $transfer = $event->transfer;

    if ($transfer->status === 2) {
        // 转账成功，更新业务状态
    } elseif ($transfer->status === 3) {
        // 转账失败，处理失败原因 $transfer->fail_reason
    }
});
```

### 13.6 转账记录表

转账记录持久化到 `app_onlinepay_transfers` 表，主要字段：

| 字段 | 说明 |
|------|------|
| transfer_no | 系统转账单号 |
| out_batch_no | 商户批次单号 |
| out_detail_no | 商户明细单号 |
| openid | 收款用户 openid |
| amount | 转账金额 |
| transfer_remark | 转账备注 |
| status | 状态：0-待处理 1-转账中 2-成功 3-失败 |
| fail_reason | 失败原因 |
| success_time | 成功时间 |
