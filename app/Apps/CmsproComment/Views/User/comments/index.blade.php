<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的评论</title>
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
                            <option value="0">待审核</option>
                            <option value="1">已通过</option>
                            <option value="2">已拒绝</option>
                            <option value="3">已隐藏</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="评论内容" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="comment-query">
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
            <table id="comment-table" lay-filter="comment-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="comment-status-tpl">
        {{# if(d.status === 0){ }}
            <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 1){ }}
            <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else if(d.status === 2){ }}
            <span class="layui-badge layui-bg-red">已拒绝</span>
        {{# } else if(d.status === 3){ }}
            <span class="layui-badge layui-bg-gray">已隐藏</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="comment-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '目标', field: 'target_type', align: 'center', width: 120, templet: function(d) {
            return d.target_type + ':' + d.target_id;
        }},
        { title: '内容', field: 'content', minWidth: 200 },
        { title: '点赞', field: 'like_count', align: 'center', width: 70 },
        { title: '回复', field: 'reply_count', align: 'center', width: 70 },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#comment-status-tpl' },
        { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
        { title: '操作', toolbar: '#comment-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#comment-table',
        url: '/user/cmspro/comment/api/comments',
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
        }, 'filter', 'print', 'exports']
    });

    form.on('submit(comment-query)', function(data) {
        table.reload('comment-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'del') {
            layer.confirm('确定要删除该评论？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/user/cmspro/comment/api/comments/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('comment-table');
                            });
                        } else {
                            layer.msg(res.msg || '删除失败', { icon: 2 });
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
