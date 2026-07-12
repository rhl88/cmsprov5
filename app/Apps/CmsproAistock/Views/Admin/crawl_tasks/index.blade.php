<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>采集日志</title>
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
            <form class="layui-form" lay-filter="taskFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">平台</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="platform_name">
                                <option value="">全部</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="keyword" placeholder="关键词" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="0">待执行</option>
                                <option value="1">执行中</option>
                                <option value="2">成功</option>
                                <option value="3">失败</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" lay-event="trigger" id="btnTrigger"><i class="fa fa-play"></i> 手动触发采集</button>
                    </div>
                </div>
            </form>
            <table id="task-table" lay-filter="task-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="task-status-tpl">
@verbatim
{{# if(d.status == 0){ }}<span class="layui-badge layui-bg-gray">待执行</span>{{# } }}
{{# if(d.status == 1){ }}<span class="layui-badge layui-bg-blue">执行中</span>{{# } }}
{{# if(d.status == 2){ }}<span class="layui-badge layui-bg-green">成功</span>{{# } }}
{{# if(d.status == 3){ }}<span class="layui-badge layui-bg-red">失败</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="task-bar">
@verbatim
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="view">查看</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 动态加载平台列表
    $.get('/api/admin/cmspro/aistock/platforms', { page:1, limit:200 }, function(res) {
        if (res.code === 0 && res.data) {
            var opts = '<option value="">全部</option>';
            res.data.forEach(function(p) { opts += '<option value="'+p.name+'">'+p.name+'</option>'; });
            $('select[name="platform_name"]').html(opts);
            form.render('select');
        }
    });

    table.render({
        elem: '#task-table',
        url: '/api/admin/cmspro/aistock/crawl-tasks',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '平台', field: 'platform_name', width: 120 },
            { title: '关键词', field: 'keyword', width: 120 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#task-status-tpl' },
            { title: '响应码', field: 'response_code', align: 'center', width: 90 },
            { title: '数据条数', field: 'data_count', align: 'center', width: 90 },
            { title: '错误信息', field: 'error_message', minWidth: 200 },
            { title: '开始时间', field: 'started_at', align: 'center', width: 170 },
            { title: '结束时间', field: 'finished_at', align: 'center', width: 170 },
            { title: '操作', toolbar: '#task-bar', align: 'center', width: 80, fixed: 'right' }
        ]],
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('task-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('tool(task-table)', function(obj) {
        if (obj.event === 'view') {
            $.get('/api/admin/cmspro/aistock/crawl-tasks/' + obj.data.id, function(res) {
                if (res.code !== 0 || !res.data) { layer.msg('获取详情失败', {icon:2}); return; }
                var d = res.data;
                var statusMap = {0:'待执行',1:'执行中',2:'成功',3:'失败'};
                var statusColor = {0:'gray',1:'blue',2:'green',3:'red'};

                var html = '<div style="padding:16px;font-size:13px;line-height:1.8;">';
                html += '<table class="layui-table" lay-skin="line" style="margin:0;">';
                html += '<colgroup><col width="120"><col></colgroup>';
                html += '<tr><td style="font-weight:600;">任务ID</td><td>' + d.id + '</td></tr>';
                html += '<tr><td style="font-weight:600;">平台</td><td>' + (d.platform_name||'-') + '</td></tr>';
                html += '<tr><td style="font-weight:600;">关键词</td><td>' + (d.keyword||'列表采集') + '</td></tr>';
                html += '<tr><td style="font-weight:600;">状态</td><td><span class="layui-badge layui-bg-' + statusColor[d.status] + '">' + statusMap[d.status] + '</span></td></tr>';
                html += '<tr><td style="font-weight:600;">响应码</td><td>' + (d.response_code||'-') + '</td></tr>';
                html += '<tr><td style="font-weight:600;">数据条数</td><td>' + (d.data_count||0) + '</td></tr>';
                html += '<tr><td style="font-weight:600;">开始时间</td><td>' + (d.started_at||'-') + '</td></tr>';
                html += '<tr><td style="font-weight:600;">结束时间</td><td>' + (d.finished_at||'-') + '</td></tr>';
                html += '</table>';

                html += '<div style="margin-top:16px;font-weight:600;border-bottom:1px solid #e6e6e6;padding-bottom:6px;">请求URL</div>';
                html += '<div style="background:#f8f8f8;padding:8px 12px;border-radius:4px;word-break:break-all;margin-top:6px;">' + (d.request_url||'-') + '</div>';

                html += '<div style="margin-top:16px;font-weight:600;border-bottom:1px solid #e6e6e6;padding-bottom:6px;">请求头</div>';
                html += '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px 12px;border-radius:4px;max-height:150px;overflow:auto;font-size:12px;margin-top:6px;white-space:pre-wrap;word-break:break-all;">' + formatJson(d.request_headers) + '</pre>';

                html += '<div style="margin-top:16px;font-weight:600;border-bottom:1px solid #e6e6e6;padding-bottom:6px;">请求参数</div>';
                html += '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px 12px;border-radius:4px;max-height:150px;overflow:auto;font-size:12px;margin-top:6px;white-space:pre-wrap;word-break:break-all;">' + formatJson(d.request_params) + '</pre>';

                if (d.error_message) {
                    html += '<div style="margin-top:16px;font-weight:600;border-bottom:1px solid #e6e6e6;padding-bottom:6px;color:#ff4d4f;">错误信息</div>';
                    html += '<pre style="background:#fff2f0;color:#ff4d4f;padding:10px 12px;border-radius:4px;max-height:100px;overflow:auto;font-size:12px;margin-top:6px;white-space:pre-wrap;word-break:break-all;">' + escapeHtml(d.error_message) + '</pre>';
                }

                html += '<div style="margin-top:16px;font-weight:600;border-bottom:1px solid #e6e6e6;padding-bottom:6px;">响应内容</div>';
                html += '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px 12px;border-radius:4px;max-height:300px;overflow:auto;font-size:12px;margin-top:6px;white-space:pre-wrap;word-break:break-all;">' + formatJson(d.response_body) + '</pre>';

                // 失败或待执行的任务显示"重新请求"按钮
                if (d.status == 3 || d.status == 0) {
                    html += '<div style="margin-top:20px;text-align:center;border-top:1px solid #e6e6e6;padding-top:16px;">';
                    html += '<button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="retryTaskBtn"><i class="layui-icon layui-icon-refresh"></i> 重新请求</button>';
                    html += '</div>';
                }

                html += '</div>';

                layer.open({
                    type: 1,
                    title: '采集日志详情 #' + d.id,
                    area: ['750px', '80%'],
                    maxmin: true,
                    content: html,
                    success: function(layero) {
                        // 绑定重新请求按钮事件
                        $('#retryTaskBtn', layero).on('click', function() {
                            var $btn = $(this);
                            $btn.addClass('layui-btn-disabled').prop('disabled', true).html('<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate layui-anim-loop"></i> 请求中...');
                            $.ajax({
                                url: '/api/admin/cmspro/aistock/crawl-tasks/' + d.id + '/retry',
                                type: 'POST',
                                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                success: function(res) {
                                    if (res.code === 0) {
                                        layer.msg(res.message, {icon:1, time:2000}, function() {
                                            layer.closeAll(); table.reload('task-table');
                                        });
                                    } else {
                                        layer.msg(res.message || '重试失败', {icon:2});
                                        $btn.removeClass('layui-btn-disabled').prop('disabled', false).html('<i class="layui-icon layui-icon-refresh"></i> 重新请求');
                                    }
                                },
                                error: function(xhr) {
                                    var msg = xhr.responseJSON ? xhr.responseJSON.message : '网络错误';
                                    layer.msg(msg, {icon:2});
                                    $btn.removeClass('layui-btn-disabled').prop('disabled', false).html('<i class="layui-icon layui-icon-refresh"></i> 重新请求');
                                }
                            });
                        });
                    }
                });
            });
        }
    });

    function formatJson(str) {
        if (!str) return '-';
        try { return JSON.stringify(JSON.parse(str), null, 2); } catch(e) { return escapeHtml(str); }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    $('#btnTrigger').on('click', function() {
        layer.confirm('确定手动触发采集任务？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aistock/crawl-tasks/trigger', type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                    table.reload('task-table');
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });
});
</script>
</body>
</html>
