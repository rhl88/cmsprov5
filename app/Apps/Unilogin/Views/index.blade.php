<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UniLogin 仪表盘</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .stat-card { text-align: center; padding: 20px; }
        .stat-card .stat-number { font-size: 36px; font-weight: bold; line-height: 1.2; }
        .stat-card .stat-label { font-size: 14px; color: #999; margin-top: 8px; }
        .stat-card .stat-icon { font-size: 40px; opacity: 0.15; position: absolute; right: 15px; top: 15px; }
        .channel-status-item { display: inline-block; margin: 5px 10px 5px 0; padding: 4px 12px; border-radius: 3px; font-size: 13px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body stat-card" style="position:relative;">
                    <i class="fa fa-sign-in stat-icon" style="color:#1e9fff;"></i>
                    <div class="stat-number" style="color:#1e9fff;" id="todayLoginCount">-</div>
                    <div class="stat-label">今日登录</div>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body stat-card" style="position:relative;">
                    <i class="fa fa-link stat-icon" style="color:#16b777;"></i>
                    <div class="stat-number" style="color:#16b777;" id="activeSessionCount">-</div>
                    <div class="stat-label">活跃会话</div>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body stat-card" style="position:relative;">
                    <i class="fa fa-plug stat-icon" style="color:#ffb800;"></i>
                    <div class="stat-number" style="color:#ffb800;" id="channelCount">-</div>
                    <div class="stat-label">启用渠道</div>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body stat-card" style="position:relative;">
                    <i class="fa fa-exclamation-triangle stat-icon" style="color:#ff5722;"></i>
                    <div class="stat-number" style="color:#ff5722;" id="todayFailCount">-</div>
                    <div class="stat-label">今日失败</div>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-row layui-col-space15">
        <div class="layui-col-md8">
            <div class="layui-card">
                <div class="layui-card-header">最近登录日志</div>
                <div class="layui-card-body">
                    <table id="log-table" lay-filter="log-table"></table>
                </div>
            </div>
        </div>
        <div class="layui-col-md4">
            <div class="layui-card">
                <div class="layui-card-header">渠道状态概览</div>
                <div class="layui-card-body" id="channelOverview">
                    <div style="text-align:center;color:#999;padding:20px;">加载中...</div>
                </div>
            </div>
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
layui.use(['table', 'jquery', 'layer'], function(){
    var table = layui.table,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    $.get('/api/admin/unilogin/logs/stats', {start_date: '{{ date("Y-m-d") }}', end_date: '{{ date("Y-m-d") }}'}, function(res) {
        if (res.code === 0) {
            $('#todayLoginCount').text(res.data.success || 0);
            $('#todayFailCount').text(res.data.fail || 0);
        }
    });

    $.get('/api/admin/unilogin/sessions', {per_page: 1, status: 1}, function(res) {
        if (res.code === 0 && res.data.pagination) {
            $('#activeSessionCount').text(res.data.pagination.total || 0);
        }
    });

    $.get('/api/admin/unilogin/channels', {per_page: 100}, function(res) {
        if (res.code === 0) {
            var items = res.data.items || [];
            var enabled = 0;
            var html = '';
            items.forEach(function(c) {
                if (c.status == 1) enabled++;
                html += '<div class="channel-status-item" style="background:' + (c.status == 1 ? '#e8f5e9' : '#f5f5f5') + ';color:' + (c.status == 1 ? '#16b777' : '#999') + ';">'
                    + '<i class="fa ' + (c.icon || 'fa-plug') + '"></i> ' + c.channel_name
                    + '</div>';
            });
            $('#channelCount').text(enabled);
            $('#channelOverview').html(html || '<div style="text-align:center;color:#999;">暂无渠道</div>');
        }
    });

    table.render({
        elem: '#log-table',
        url: '/api/admin/unilogin/logs',
        page: { layout: ['count','prev','page','next','limit'], groups: 3, limit: 10, limits: [10,20] },
        cols: [[
            { title: '用户', field: 'username', width: 100 },
            { title: '登录方式', field: 'login_type', width: 90, align: 'center' },
            { title: '渠道', field: 'channel_code', width: 90, align: 'center' },
            { title: 'IP地址', field: 'ip_address', width: 130 },
            { title: '结果', field: 'login_result', width: 70, align: 'center', templet: '#log-result-tpl' },
            { title: '风险', field: 'risk_level', width: 60, align: 'center', templet: '#log-risk-tpl' },
            { title: '时间', field: 'create_time', width: 170 }
        ]],
        skin: false,
        defaultToolbar: [],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });
});
</script>
</body>
</html>
