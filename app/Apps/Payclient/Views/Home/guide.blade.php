@extends('payclient::layouts.home')

@section('title', '接入指南 - 聚合支付 - CMSPRO')

@section('content')
<div class="page-banner">
    <h1>接入指南</h1>
    <p>快速了解聚合支付 API 接入方式与签名算法</p>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">API 端点</h2>
        <p class="section-subtitle">标准 RESTful 接口，覆盖支付全流程</p>
        <div class="api-table-wrapper">
            <table class="api-table">
                <thead>
                    <tr>
                        <th>方法</th>
                        <th>端点</th>
                        <th>说明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="method-post">POST</span></td>
                        <td class="api-path">/api/payment/v1/project/apply</td>
                        <td>提交项目申请</td>
                    </tr>
                    <tr>
                        <td><span class="method-get">GET</span></td>
                        <td class="api-path">/api/payment/v1/project/status</td>
                        <td>查询申请状态</td>
                    </tr>
                    <tr>
                        <td><span class="method-get">GET</span></td>
                        <td class="api-path">/api/payment/v1/project/credentials</td>
                        <td>获取API凭证</td>
                    </tr>
                    <tr>
                        <td><span class="method-post">POST</span></td>
                        <td class="api-path">/api/payment/v1/pay/create</td>
                        <td>创建支付订单</td>
                    </tr>
                    <tr>
                        <td><span class="method-get">GET</span></td>
                        <td class="api-path">/api/payment/v1/pay/query</td>
                        <td>查询订单</td>
                    </tr>
                    <tr>
                        <td><span class="method-post">POST</span></td>
                        <td class="api-path">/api/payment/v1/pay/close</td>
                        <td>关闭订单</td>
                    </tr>
                    <tr>
                        <td><span class="method-post">POST</span></td>
                        <td class="api-path">/api/payment/v1/refund/create</td>
                        <td>创建退款</td>
                    </tr>
                    <tr>
                        <td><span class="method-get">GET</span></td>
                        <td class="api-path">/api/payment/v1/refund/query</td>
                        <td>查询退款</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">签名算法</h2>
        <p class="section-subtitle">HMAC-SHA256 签名验证，保障请求安全</p>
        <div class="sign-steps">
            <div class="sign-step">
                <div class="sign-step-num">1</div>
                <div class="sign-step-body">
                    <h3>移除 sign 参数</h3>
                    <p>从请求参数中移除 <code>sign</code> 字段</p>
                </div>
            </div>
            <div class="sign-step">
                <div class="sign-step-num">2</div>
                <div class="sign-step-body">
                    <h3>递归展平嵌套参数</h3>
                    <p>将嵌套的数组/对象参数展平为 <code>key.subkey</code> 格式</p>
                </div>
            </div>
            <div class="sign-step">
                <div class="sign-step-num">3</div>
                <div class="sign-step-body">
                    <h3>按 key 字典序排序</h3>
                    <p>对所有参数键名按 ASCII 字典序升序排列</p>
                </div>
            </div>
            <div class="sign-step">
                <div class="sign-step-num">4</div>
                <div class="sign-step-body">
                    <h3>http_build_query 拼接</h3>
                    <p>使用 <code>http_build_query</code> 将排序后的参数拼接为字符串</p>
                </div>
            </div>
            <div class="sign-step">
                <div class="sign-step-num">5</div>
                <div class="sign-step-body">
                    <h3>追加密钥</h3>
                    <p>在拼接字符串末尾追加 <code>&amp;key={secret}</code></p>
                </div>
            </div>
            <div class="sign-step">
                <div class="sign-step-num">6</div>
                <div class="sign-step-body">
                    <h3>HMAC-SHA256 计算</h3>
                    <p>使用 <code>hash_hmac('sha256', signString, secret)</code> 生成最终签名</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">错误码参考</h2>
        <p class="section-subtitle">常见错误码及处理建议</p>
        <div class="api-table-wrapper">
            <table class="api-table">
                <thead>
                    <tr>
                        <th>错误码</th>
                        <th>说明</th>
                        <th>处理建议</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>40001</code></td>
                        <td>参数错误</td>
                        <td>检查请求参数是否完整、格式是否正确</td>
                    </tr>
                    <tr>
                        <td><code>40002</code></td>
                        <td>签名验证失败</td>
                        <td>检查签名算法和密钥是否正确</td>
                    </tr>
                    <tr>
                        <td><code>40003</code></td>
                        <td>项目未审核</td>
                        <td>等待管理员审核通过后再发起请求</td>
                    </tr>
                    <tr>
                        <td><code>40004</code></td>
                        <td>订单不存在</td>
                        <td>检查订单号是否正确</td>
                    </tr>
                    <tr>
                        <td><code>40005</code></td>
                        <td>订单状态异常</td>
                        <td>订单当前状态不允许此操作</td>
                    </tr>
                    <tr>
                        <td><code>50001</code></td>
                        <td>支付渠道异常</td>
                        <td>联系技术支持排查渠道问题</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.api-table-wrapper {
    overflow-x: auto;
}

.api-table {
    width: 100%;
    border-collapse: collapse;
    background: var(--bg);
    border-radius: var(--radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow);
}

.api-table th,
.api-table td {
    padding: 14px 20px;
    text-align: left;
    border-bottom: 1px solid var(--border);
    font-size: 14px;
}

.api-table th {
    background: var(--bg-gray);
    font-weight: 600;
    color: var(--text);
}

.api-table tbody tr:hover {
    background: var(--bg-gray);
}

.api-table tbody tr:last-child td {
    border-bottom: none;
}

.method-post,
.method-get {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.method-post {
    background: #dcfce7;
    color: #16a34a;
}

.method-get {
    background: #dbeafe;
    color: #2563eb;
}

.api-path {
    font-family: "SF Mono", "Fira Code", "Consolas", monospace;
    font-size: 13px;
    color: var(--text-secondary);
}

.sign-steps {
    max-width: 700px;
    margin: 0 auto;
}

.sign-step {
    display: flex;
    gap: 20px;
    padding: 20px 0;
    border-bottom: 1px solid var(--border);
}

.sign-step:last-child {
    border-bottom: none;
}

.sign-step-num {
    width: 36px;
    height: 36px;
    background: var(--primary);
    color: #fff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: 700;
    flex-shrink: 0;
}

.sign-step-body h3 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 4px;
}

.sign-step-body p {
    font-size: 14px;
    color: var(--text-secondary);
    line-height: 1.7;
}

.sign-step-body code {
    background: var(--bg-gray);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 13px;
    color: var(--primary);
    font-family: "SF Mono", "Fira Code", "Consolas", monospace;
}

.api-table code {
    background: var(--bg-gray);
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 13px;
    color: var(--primary);
    font-family: "SF Mono", "Fira Code", "Consolas", monospace;
}

@media screen and (max-width: 768px) {
    .api-table th:nth-child(3),
    .api-table td:nth-child(3) {
        display: none;
    }
}
</style>
@endsection
