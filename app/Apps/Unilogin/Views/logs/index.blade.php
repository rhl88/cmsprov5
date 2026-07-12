<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>登录日志</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="logFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">用户ID</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="text" name="user_id" placeholder="用户ID" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">登录类型</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="login_type">
                                <option value="">全部类型</option>
                                <option value="password">密码登录</option>
                                <option value="email">邮箱登录</option>
                                <option value="phone">手机登录</option>
                                <option value="social">社交登录</option>
                                <option value="2fa">双因素认证</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">结果</label>
                        <div class="layui-input-inline" style="width:100px;">
                            <select name="login_result">
                                <option value="">全部</option>
                                <option value="1">成功</option>
                                <option value="0">失败</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">开始日期</label>
                        <div class="layui-input-inline" style="width:150px;">
                            <input type="text" name="start_date" id="startDate" placeholder="开始日期" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">结束日期</label>
                        <div class="layui-input-inline" style="width:150px;">
                            <input type="text" name="end_date" id="endDate" placeholder="结束日期" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="log-table" lay-filter="log-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="log-result-tpl">
@verbatim
{{# if(d.login_result == 1){ }}
    <span class="layui-badge layui-bg-green">成功</span>
{{# } else { }}
    <span class="layui-badge">失败</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="log-risk-tpl">
@verbatim
{{# if(d.risk_level == 0){ }}
    <span class="layui-badge layui-bg-green">低</span>
{{# } else if(d.risk_level == 1){ }}
    <span class="layui-badge layui-bg-orange">中</span>
{{# } else { }}
    <span class="layui-badge">高</span>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    laydate.render({ elem: '#startDate', format: 'yyyy-MM-dd' });
    laydate.render({ elem: '#endDate', format: 'yyyy-MM-dd' });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '用户', field: 'username', width: 110 },
        { title: '登录方式', field: 'login_type', width: 100, align: 'center' },
        { title: '渠道', field: 'channel_code', width: 90, align: 'center' },
        { title: 'IP地址', field: 'ip_address', width: 130 },
        { title: '位置', field: 'location', width: 100 },
        { title: '结果', field: 'login_result', width: 80, align: 'center', templet: '#log-result-tpl' },
        { title: '风险等级', field: 'risk_level', width: 90, align: 'center', templet: '#log-risk-tpl' },
        { title: '失败原因', field: 'fail_reason', minWidth: 120 },
        { title: '时间', field: 'create_time', width: 170 }
    ]];

    table.render({
        elem: '#log-table',
        url: '/api/admin/unilogin/logs',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('log-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(log-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('log-table');
        }
    });
});
</script>
</body>
</html>
