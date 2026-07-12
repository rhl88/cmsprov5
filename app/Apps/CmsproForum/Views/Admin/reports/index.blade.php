<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>举报管理</title>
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
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="0">待处理</option>
                            <option value="1">确认违规</option>
                            <option value="2">已驳回</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="type">
                            <option value="">全部类型</option>
                            <option value="topic">举报帖子</option>
                            <option value="reply">举报回复</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="report-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="report-table" lay-filter="report-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="report-status-tpl">
        {{# if(d.status === 0){ }}
            <span class="layui-badge layui-bg-orange">待处理</span>
        {{# } else if(d.status === 1){ }}
            <span class="layui-badge">确认违规</span>
        {{# } else if(d.status === 2){ }}
            <span class="layui-badge layui-bg-green">已驳回</span>
        {{# } }}
    </script>

    <script type="text/html" id="report-type-tpl">
        {{# if(d.reportable_type === 'topic'){ }}
            <span class="layui-badge layui-bg-blue">帖子</span>
        {{# } else if(d.reportable_type === 'reply'){ }}
            <span class="layui-badge layui-bg-cyan">回复</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="report-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var dropdown = layui.dropdown;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '类型', field: 'reportable_type', align: 'center', width: 80, templet: '#report-type-tpl' },
        { title: '举报内容', field: 'reportable_summary', minWidth: 200 },
        { title: '举报原因', field: 'reason', minWidth: 160 },
        { title: '举报人', field: 'reporter_name', align: 'center', width: 100 },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#report-status-tpl' },
        { title: '举报时间', field: 'created_at', align: 'center', width: 170 },
        { title: '处理时间', field: 'handled_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#report-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#report-table',
        url: '/admin/cmspro/forum/api/reports',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],

    });

    form.on('submit(report-query)', function(data) {
        table.reload('report-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(report-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('report-table');
        }
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            var menuItems = [];
            if (obj.data.status === 0) {
                menuItems.push({ title: '确认违规', id: 'confirm' });
                menuItems.push({ title: '驳回', id: 'dismiss' });
            }
            menuItems.push({ title: '查看详情', id: 'view' });

            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: menuItems,
                click: function(menudata) {
                    if (menudata.id === 'confirm') {
                        window.handleReport(obj, 'confirmed');
                    } else if (menudata.id === 'dismiss') {
                        window.handleReport(obj, 'dismissed');
                    } else if (menudata.id === 'view') {
                        window.viewDetail(obj);
                    }
                }
            });
        }
    });

    window.handleReport = function(obj, result) {
        var resultText = result === 'confirmed' ? '确认违规' : '驳回';
        layer.confirm('确定要' + resultText + '该举报？', { icon: 3, title: '操作提示' }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/reports/' + obj.data.id + '/handle',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: result === 'confirmed' ? 1 : 2, handle_result: resultText }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('处理成功', { icon: 1, time: 1000 }, function() {
                            table.reload('report-table');
                        });
                    } else {
                        layer.msg(res.msg || '处理失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };

    window.viewDetail = function(obj) {
        var content = '<div style="padding:20px">' +
            '<p><strong>举报类型：</strong>' + (obj.data.reportable_type === 'topic' ? '帖子' : '回复') + '</p>' +
            '<p><strong>举报内容：</strong>' + (obj.data.reportable_summary || '') + '</p>' +
            '<p><strong>举报原因：</strong>' + (obj.data.reason || '') + '</p>' +
            '<p><strong>举报人：</strong>' + (obj.data.reporter_name || '') + '</p>' +
            '<p><strong>举报时间：</strong>' + (obj.data.created_at || '') + '</p>' +
            '</div>';
        layer.open({
            type: 1,
            title: '举报详情',
            area: ['500px', '350px'],
            content: content
        });
    };
});
</script>
</body>
</html>
