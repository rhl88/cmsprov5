<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的收藏</title>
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
            <table id="favorite-table" lay-filter="favorite-table"></table>
        </div>
    </div>

    <script type="text/html" id="favorite-bar">
        <div class="layui-btn-container">
            <button class="layui-btn layui-btn-danger layui-btn-xs" lay-event="unfav">取消收藏</button>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery'], function() {
    var table = layui.table;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { type: 'checkbox' },
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '帖子标题', field: 'topic_title', minWidth: 250 },
        { title: '作者', field: 'author_name', align: 'center', width: 100 },
        { title: '回复数', field: 'reply_count', align: 'center', width: 80 },
        { title: '收藏时间', field: 'created_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#favorite-bar', align: 'center', width: 120, fixed: 'right' }
    ]];

    table.render({
        elem: '#favorite-table',
        url: '/user/cmspro/forum/api/favorites',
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

    table.on('tool(favorite-table)', function(obj) {
        if (obj.event === 'unfav') {
            layer.confirm('确定要取消收藏该帖子？', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/user/cmspro/forum/api/favorites/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('已取消收藏', { icon: 1, time: 1000 }, function() {
                                table.reload('favorite-table');
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
            });
        }
    });
});
</script>
</body>
</html>
