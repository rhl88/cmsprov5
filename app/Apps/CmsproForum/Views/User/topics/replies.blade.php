<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的回复</title>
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
            <table id="reply-table" lay-filter="reply-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="reply-status-tpl">
        {{# if(d.status === 'pending'){ }}
            <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 'approved'){ }}
            <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else if(d.status === 'hidden'){ }}
            <span class="layui-badge layui-bg-gray">已隐藏</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="reply-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery', 'common', 'dropdown'], function() {
    var table = layui.table;
    var $ = layui.jquery;
    var dropdown = layui.dropdown;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '回复内容', field: 'content', minWidth: 250 },
        { title: '关联帖子', field: 'topic_title', minWidth: 180 },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#reply-status-tpl' },
        { title: '创建时间', field: 'created_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#reply-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#reply-table',
        url: '/user/cmspro/forum/api/replies',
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

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: [
                    { title: '查看帖子', id: 'view' },
                    { title: '删除', id: 'del' }
                ],
                click: function(menudata) {
                    if (menudata.id === 'view') {
                        window.viewTopic(obj);
                    } else if (menudata.id === 'del') {
                        window.removeReply(obj);
                    }
                }
            });
        }
    });

    window.viewTopic = function(obj) {
        window.open('/forum/t/' + obj.data.topic_id, '_blank');
    };

    window.removeReply = function(obj) {
        layer.confirm('确定要删除该回复？', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/user/cmspro/forum/api/replies/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('reply-table');
                        });
                    } else {
                        layer.msg(res.message || '删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };
});
</script>
</body>
</html>
