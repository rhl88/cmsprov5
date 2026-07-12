<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>开发者中心</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .api-section { margin-bottom: 15px; }
        .api-section .layui-collapse { margin-bottom: 0; }
        .param-table { width: 100%; margin: 10px 0; }
        .param-table th { background: #f2f2f2; padding: 8px 12px; text-align: left; font-weight: 600; }
        .param-table td { padding: 6px 12px; border-bottom: 1px solid #eee; }
        .param-table tr:last-child td { border-bottom: none; }
        .response-box { background: #1e1e1e; color: #d4d4d4; padding: 12px 16px; border-radius: 4px; font-family: Consolas, monospace; font-size: 13px; white-space: pre-wrap; word-break: break-all; max-height: 400px; overflow-y: auto; }
        .param-row { display: flex; align-items: center; margin-bottom: 8px; gap: 8px; }
        .param-row .layui-input { flex: 1; }
        .param-row .layui-btn { flex-shrink: 0; }
        .result-area { margin-top: 15px; }
        .debug-params { min-height: 100px; }
        .method-badge { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; font-weight: 600; color: #fff; margin-right: 6px; }
        .method-post { background: #49cc90; }
        .method-get { background: #61affe; }
        .api-url { font-family: Consolas, monospace; font-size: 13px; color: #333; }
        .tab-desc { padding: 10px 0; color: #666; font-size: 14px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="devTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">API 文档</li>
                    <li>接口调试</li>
                    <li>在线测试</li>
                    <li>签名工具</li>
                </ul>
                <div class="layui-tab-content">

                    <div class="layui-tab-item layui-show">
                        <div class="tab-desc">商户支付接口文档，包含统一下单、订单查询、退款申请、退款查询、关闭订单等接口。</div>
                        <div class="api-section">
                            <div class="layui-collapse" lay-filter="apiCollapse">
                                <div class="layui-colla-item">
                                    <h2 class="layui-colla-title"><span class="method-badge method-post">POST</span><span class="api-url">/api/payment/pay/create</span> 统一下单</h2>
                                    <div class="layui-colla-content">
                                        <p>商户通过此接口创建支付订单，获取支付参数后引导用户完成支付。</p>
                                        <table class="param-table">
                                            <thead><tr><th>参数名</th><th>类型</th><th>必填</th><th>说明</th></tr></thead>
                                            <tbody>
                                                <tr><td>app_id</td><td>string</td><td>是</td><td>商户应用ID</td></tr>
                                                <tr><td>out_trade_no</td><td>string</td><td>是</td><td>商户订单号，同一app_id下唯一</td></tr>
                                                <tr><td>amount</td><td>number</td><td>是</td><td>订单金额，单位：元</td></tr>
                                                <tr><td>channel_code</td><td>string</td><td>是</td><td>支付渠道编码</td></tr>
                                                <tr><td>notify_url</td><td>string</td><td>是</td><td>异步通知地址</td></tr>
                                                <tr><td>subject</td><td>string</td><td>是</td><td>订单标题</td></tr>
                                                <tr><td>body</td><td>string</td><td>否</td><td>订单描述</td></tr>
                                            </tbody>
                                        </table>
                                        <p><strong>响应示例：</strong></p>
                                        <div class="response-box">{
  "code": 0,
  "message": "success",
  "data": {
    "order_no": "PAY202605280001",
    "pay_url": "https://pay.example.com/cashier?token=xxx",
    "status": 0
  }
}</div>
                                    </div>
                                </div>
                                <div class="layui-colla-item">
                                    <h2 class="layui-colla-title"><span class="method-badge method-get">GET</span><span class="api-url">/api/payment/pay/query</span> 订单查询</h2>
                                    <div class="layui-colla-content">
                                        <p>通过系统订单号或商户订单号查询订单状态。</p>
                                        <table class="param-table">
                                            <thead><tr><th>参数名</th><th>类型</th><th>必填</th><th>说明</th></tr></thead>
                                            <tbody>
                                                <tr><td>app_id</td><td>string</td><td>是</td><td>商户应用ID</td></tr>
                                                <tr><td>order_no</td><td>string</td><td>否</td><td>系统订单号（与out_trade_no二选一）</td></tr>
                                                <tr><td>out_trade_no</td><td>string</td><td>否</td><td>商户订单号（与order_no二选一）</td></tr>
                                            </tbody>
                                        </table>
                                        <p><strong>响应示例：</strong></p>
                                        <div class="response-box">{
  "code": 0,
  "message": "success",
  "data": {
    "order_no": "PAY202605280001",
    "out_trade_no": "M202605280001",
    "amount": "100.00",
    "real_amount": "100.00",
    "status": 1,
    "create_time": "2026-05-28 10:00:00"
  }
}</div>
                                    </div>
                                </div>
                                <div class="layui-colla-item">
                                    <h2 class="layui-colla-title"><span class="method-badge method-post">POST</span><span class="api-url">/api/payment/refund/create</span> 退款申请</h2>
                                    <div class="layui-colla-content">
                                        <p>对已支付的订单发起退款申请。</p>
                                        <table class="param-table">
                                            <thead><tr><th>参数名</th><th>类型</th><th>必填</th><th>说明</th></tr></thead>
                                            <tbody>
                                                <tr><td>app_id</td><td>string</td><td>是</td><td>商户应用ID</td></tr>
                                                <tr><td>order_no</td><td>string</td><td>是</td><td>系统订单号</td></tr>
                                                <tr><td>refund_amount</td><td>number</td><td>是</td><td>退款金额，单位：元</td></tr>
                                                <tr><td>refund_reason</td><td>string</td><td>否</td><td>退款原因</td></tr>
                                            </tbody>
                                        </table>
                                        <p><strong>响应示例：</strong></p>
                                        <div class="response-box">{
  "code": 0,
  "message": "success",
  "data": {
    "refund_no": "REF202605280001",
    "order_no": "PAY202605280001",
    "refund_amount": "50.00",
    "status": 0
  }
}</div>
                                    </div>
                                </div>
                                <div class="layui-colla-item">
                                    <h2 class="layui-colla-title"><span class="method-badge method-get">GET</span><span class="api-url">/api/payment/refund/query</span> 退款查询</h2>
                                    <div class="layui-colla-content">
                                        <p>通过退款单号查询退款状态。</p>
                                        <table class="param-table">
                                            <thead><tr><th>参数名</th><th>类型</th><th>必填</th><th>说明</th></tr></thead>
                                            <tbody>
                                                <tr><td>app_id</td><td>string</td><td>是</td><td>商户应用ID</td></tr>
                                                <tr><td>refund_no</td><td>string</td><td>是</td><td>退款单号</td></tr>
                                            </tbody>
                                        </table>
                                        <p><strong>响应示例：</strong></p>
                                        <div class="response-box">{
  "code": 0,
  "message": "success",
  "data": {
    "refund_no": "REF202605280001",
    "order_no": "PAY202605280001",
    "refund_amount": "50.00",
    "status": 1,
    "create_time": "2026-05-28 11:00:00"
  }
}</div>
                                    </div>
                                </div>
                                <div class="layui-colla-item">
                                    <h2 class="layui-colla-title"><span class="method-badge method-post">POST</span><span class="api-url">/api/payment/pay/close</span> 关闭订单</h2>
                                    <div class="layui-colla-content">
                                        <p>关闭未支付的订单，关闭后不可再支付。</p>
                                        <table class="param-table">
                                            <thead><tr><th>参数名</th><th>类型</th><th>必填</th><th>说明</th></tr></thead>
                                            <tbody>
                                                <tr><td>app_id</td><td>string</td><td>是</td><td>商户应用ID</td></tr>
                                                <tr><td>order_no</td><td>string</td><td>是</td><td>系统订单号</td></tr>
                                            </tbody>
                                        </table>
                                        <p><strong>响应示例：</strong></p>
                                        <div class="response-box">{
  "code": 0,
  "message": "success",
  "data": {
    "order_no": "PAY202605280001",
    "status": 2
  }
}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="layui-tab-item">
                        <div class="tab-desc">选择接口和项目，填写参数后发送调试请求，查看实时响应。</div>
                        <form class="layui-form" lay-filter="debugForm">
                            <div class="layui-form-item">
                                <div class="layui-inline">
                                    <label class="layui-form-label">选择项目</label>
                                    <div class="layui-input-inline" style="width:200px;">
                                        <select name="debug_project_id" id="debugProject" lay-filter="debugProject">
                                            <option value="">请选择项目</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="layui-inline">
                                    <label class="layui-form-label">选择接口</label>
                                    <div class="layui-input-inline" style="width:260px;">
                                        <select name="debug_api" id="debugApi" lay-filter="debugApi">
                                            <option value="">请选择接口</option>
                                            <option value="pay_create">统一下单 POST /api/payment/pay/create</option>
                                            <option value="pay_query">订单查询 GET /api/payment/pay/query</option>
                                            <option value="refund_create">退款申请 POST /api/payment/refund/create</option>
                                            <option value="refund_query">退款查询 GET /api/payment/refund/query</option>
                                            <option value="pay_close">关闭订单 POST /api/payment/pay/close</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">请求参数</label>
                                <div class="layui-input-block" id="debugParamsArea">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="btnDebugSend"><i class="fa fa-paper-plane"></i> 发送请求</button>
                                    <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                                </div>
                            </div>
                        </form>
                        <div class="result-area" id="debugResult" style="display:none;">
                            <div class="layui-form-label" style="text-align:left;padding-left:0;">响应结果</div>
                            <div class="response-box" id="debugResponse"></div>
                        </div>
                    </div>

                    <div class="layui-tab-item">
                        <div class="tab-desc">选择项目和渠道，快速创建一笔测试订单，验证支付流程是否正常。</div>
                        <form class="layui-form" lay-filter="testForm">
                            <div class="layui-form-item">
                                <div class="layui-inline">
                                    <label class="layui-form-label">选择项目</label>
                                    <div class="layui-input-inline" style="width:200px;">
                                        <select name="test_project_id" id="testProject" lay-filter="testProject">
                                            <option value="">请选择项目</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="layui-inline">
                                    <label class="layui-form-label">选择渠道</label>
                                    <div class="layui-input-inline" style="width:200px;">
                                        <select name="test_channel_id" id="testChannel">
                                            <option value="">请选择渠道</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-inline">
                                    <label class="layui-form-label">金额(元)</label>
                                    <div class="layui-input-inline" style="width:150px;">
                                        <input type="number" name="test_amount" value="0.01" step="0.01" min="0.01" class="layui-input" placeholder="测试金额">
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="btnTestOrder"><i class="fa fa-play-circle"></i> 创建测试订单</button>
                                </div>
                            </div>
                        </form>
                        <div class="result-area" id="testResult" style="display:none;">
                            <div class="layui-form-label" style="text-align:left;padding-left:0;">测试结果</div>
                            <div class="response-box" id="testResponse"></div>
                        </div>
                    </div>

                    <div class="layui-tab-item">
                        <div class="tab-desc">选择项目并输入业务参数，系统将自动补充 app_id、timestamp、nonce 并计算签名。</div>
                        <form class="layui-form" lay-filter="signForm">
                            <div class="layui-form-item">
                                <div class="layui-inline">
                                    <label class="layui-form-label">选择项目</label>
                                    <div class="layui-input-inline" style="width:200px;">
                                        <select name="sign_project_id" id="signProject" lay-filter="signProject">
                                            <option value="">请选择项目</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">业务参数</label>
                                <div class="layui-input-block" id="signParamsArea">
                                    <div class="param-row" data-index="0">
                                        <input type="text" name="sign_key_0" placeholder="参数名" class="layui-input" style="width:180px;flex:none;">
                                        <input type="text" name="sign_val_0" placeholder="参数值" class="layui-input">
                                        <button type="button" class="layui-btn layui-btn-xs layui-btn-danger btn-remove-param" style="display:none;"><i class="fa fa-minus"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn layui-btn-sm" id="btnAddParam"><i class="fa fa-plus"></i> 添加参数</button>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnCalcSign"><i class="fa fa-calculator"></i> 计算签名</button>
                                </div>
                            </div>
                        </form>
                        <div class="result-area" id="signResult" style="display:none;">
                            <div class="layui-form-label" style="text-align:left;padding-left:0;">签名结果</div>
                            <div class="response-box" id="signResponse"></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['element', 'form', 'jquery', 'layer'], function(){
    var element = layui.element,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var projectList = [];

    function loadProjects() {
        $.get('/admin/payment/api/dev/projects', function(res) {
            if (res.code === 0) {
                projectList = res.data || [];
                var options = '<option value="">请选择项目</option>';
                projectList.forEach(function(p) {
                    var apiKey = p.api_keys && p.api_keys.length > 0 ? p.api_keys[0].api_key : '';
                    options += '<option value="'+p.id+'" data-apikey="'+apiKey+'">'+p.name+'</option>';
                });
                $('#debugProject, #testProject, #signProject').html(options);
                form.render('select');
            }
        });
    }

    function loadChannels() {
        $.get('/admin/payment/api/channels/simple', function(res) {
            if (res.code === 0) {
                var options = '<option value="">请选择渠道</option>';
                (res.data || []).forEach(function(c) {
                    options += '<option value="'+c.id+'" data-code="'+c.code+'">'+c.name+'</option>';
                });
                $('#testChannel').html(options);
                form.render('select');
            }
        });
    }

    loadProjects();
    loadChannels();

    var apiFields = {
        pay_create: [
            { name: 'out_trade_no', label: '商户订单号', required: true },
            { name: 'amount', label: '金额(元)', required: true },
            { name: 'channel_code', label: '渠道编码', required: true },
            { name: 'notify_url', label: '通知地址', required: true },
            { name: 'subject', label: '订单标题', required: true },
            { name: 'body', label: '订单描述', required: false }
        ],
        pay_query: [
            { name: 'order_no', label: '系统订单号', required: false },
            { name: 'out_trade_no', label: '商户订单号', required: false }
        ],
        refund_create: [
            { name: 'order_no', label: '系统订单号', required: true },
            { name: 'refund_amount', label: '退款金额(元)', required: true },
            { name: 'refund_reason', label: '退款原因', required: false }
        ],
        refund_query: [
            { name: 'refund_no', label: '退款单号', required: true }
        ],
        pay_close: [
            { name: 'order_no', label: '系统订单号', required: true }
        ]
    };

    var apiUrls = {
        pay_create: { url: '/api/payment/pay/create', method: 'POST' },
        pay_query: { url: '/api/payment/pay/query', method: 'GET' },
        refund_create: { url: '/api/payment/refund/create', method: 'POST' },
        refund_query: { url: '/api/payment/refund/query', method: 'GET' },
        pay_close: { url: '/api/payment/pay/close', method: 'POST' }
    };

    form.on('select(debugApi)', function(data) {
        var fields = apiFields[data.value] || [];
        var html = '';
        fields.forEach(function(f) {
            var reqMark = f.required ? '<span style="color:red;">*</span> ' : '';
            html += '<div class="layui-inline" style="margin-bottom:8px;">';
            html += '<label class="layui-form-label" style="width:100px;">'+reqMark+f.label+'</label>';
            html += '<div class="layui-input-inline" style="width:220px;">';
            html += '<input type="text" name="debug_'+f.name+'" placeholder="'+f.label+'" class="layui-input">';
            html += '</div></div>';
        });
        $('#debugParamsArea').html(html);
    });

    $('#btnDebugSend').on('click', function() {
        var projectId = $('#debugProject').val();
        var apiCode = $('#debugApi').val();

        if (!projectId) { layer.msg('请选择项目', {icon:0}); return; }
        if (!apiCode) { layer.msg('请选择接口', {icon:0}); return; }

        var apiKey = '';
        projectList.forEach(function(p) {
            if (p.id == projectId && p.api_keys && p.api_keys.length > 0) {
                apiKey = p.api_keys[0].api_key;
            }
        });

        if (!apiKey) { layer.msg('该项目无可用API Key', {icon:0}); return; }

        var apiInfo = apiUrls[apiCode];
        var params = { app_id: apiKey };
        var fields = apiFields[apiCode] || [];
        fields.forEach(function(f) {
            var val = $('input[name="debug_'+f.name+'"]').val();
            if (val) params[f.name] = val;
        });

        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payment/api/dev/sign',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ app_id: apiKey, params: params }),
            success: function(signRes) {
                if (signRes.code !== 0) {
                    layer.close(loadIdx);
                    layer.msg(signRes.message || '签名失败', {icon:2});
                    return;
                }

                var signedParams = signRes.data.params;
                signedParams.sign = signRes.data.sign;

                $.ajax({
                    url: apiInfo.url,
                    type: apiInfo.method,
                    contentType: 'application/json',
                    data: apiInfo.method === 'GET' ? signedParams : JSON.stringify(signedParams),
                    success: function(res) {
                        layer.close(loadIdx);
                        $('#debugResult').show();
                        $('#debugResponse').text(JSON.stringify(res, null, 2));
                    },
                    error: function(xhr) {
                        layer.close(loadIdx);
                        $('#debugResult').show();
                        try {
                            $('#debugResponse').text(JSON.stringify(JSON.parse(xhr.responseText), null, 2));
                        } catch(e) {
                            $('#debugResponse').text('请求失败: ' + xhr.status + ' ' + xhr.statusText);
                        }
                    }
                });
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('签名请求失败', {icon:2});
            }
        });
    });

    $('#btnTestOrder').on('click', function() {
        var projectId = $('#testProject').val();
        var channelId = $('#testChannel').val();
        var amount = $('input[name="test_amount"]').val();

        if (!projectId) { layer.msg('请选择项目', {icon:0}); return; }
        if (!channelId) { layer.msg('请选择渠道', {icon:0}); return; }
        if (!amount || amount <= 0) { layer.msg('请输入有效金额', {icon:0}); return; }

        var apiKey = '';
        var channelCode = '';
        projectList.forEach(function(p) {
            if (p.id == projectId && p.api_keys && p.api_keys.length > 0) {
                apiKey = p.api_keys[0].api_key;
            }
        });
        $('#testChannel option:selected').each(function() {
            channelCode = $(this).data('code') || '';
        });

        if (!apiKey) { layer.msg('该项目无可用API Key', {icon:0}); return; }

        var params = {
            app_id: apiKey,
            out_trade_no: 'TEST' + Date.now(),
            amount: amount,
            channel_code: channelCode,
            notify_url: 'https://example.com/test/notify',
            subject: '测试订单'
        };

        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payment/api/dev/sign',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ app_id: apiKey, params: params }),
            success: function(signRes) {
                if (signRes.code !== 0) {
                    layer.close(loadIdx);
                    layer.msg(signRes.message || '签名失败', {icon:2});
                    return;
                }

                var signedParams = signRes.data.params;
                signedParams.sign = signRes.data.sign;

                $.ajax({
                    url: '/api/payment/pay/create',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(signedParams),
                    success: function(res) {
                        layer.close(loadIdx);
                        $('#testResult').show();
                        $('#testResponse').text(JSON.stringify(res, null, 2));
                    },
                    error: function(xhr) {
                        layer.close(loadIdx);
                        $('#testResult').show();
                        try {
                            $('#testResponse').text(JSON.stringify(JSON.parse(xhr.responseText), null, 2));
                        } catch(e) {
                            $('#testResponse').text('请求失败: ' + xhr.status + ' ' + xhr.statusText);
                        }
                    }
                });
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('签名请求失败', {icon:2});
            }
        });
    });

    var paramIndex = 1;

    $('#btnAddParam').on('click', function() {
        var html = '<div class="param-row" data-index="'+paramIndex+'">';
        html += '<input type="text" name="sign_key_'+paramIndex+'" placeholder="参数名" class="layui-input" style="width:180px;flex:none;">';
        html += '<input type="text" name="sign_val_'+paramIndex+'" placeholder="参数值" class="layui-input">';
        html += '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger btn-remove-param"><i class="fa fa-minus"></i></button>';
        html += '</div>';
        $('#signParamsArea').append(html);
        paramIndex++;
    });

    $(document).on('click', '.btn-remove-param', function() {
        $(this).closest('.param-row').remove();
    });

    $('#btnCalcSign').on('click', function() {
        var projectId = $('#signProject').val();
        if (!projectId) { layer.msg('请选择项目', {icon:0}); return; }

        var apiKey = '';
        projectList.forEach(function(p) {
            if (p.id == projectId && p.api_keys && p.api_keys.length > 0) {
                apiKey = p.api_keys[0].api_key;
            }
        });

        if (!apiKey) { layer.msg('该项目无可用API Key', {icon:0}); return; }

        var params = {};
        $('#signParamsArea .param-row').each(function() {
            var key = $(this).find('input:first').val();
            var val = $(this).find('input:eq(1)').val();
            if (key) params[key] = val;
        });

        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payment/api/dev/sign',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ app_id: apiKey, params: params }),
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    $('#signResult').show();
                    $('#signResponse').text(JSON.stringify(res.data, null, 2));
                } else {
                    layer.msg(res.message || '计算失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    });
});
</script>
</body>
</html>
