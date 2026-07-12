<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的帖子</title>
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
                            <option value="pending">待审核</option>
                            <option value="approved">已通过</option>
                            <option value="hidden">已隐藏</option>
                            <option value="closed">已关闭</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="帖子标题" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="topic-query">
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
            <table id="topic-table" lay-filter="topic-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="topic-status-tpl">
        {{# if(d.status === 'pending'){ }}
            <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 'approved'){ }}
            <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else if(d.status === 'hidden'){ }}
            <span class="layui-badge layui-bg-gray">已隐藏</span>
        {{# } else if(d.status === 'closed'){ }}
            <span class="layui-badge">已关闭</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="topic-bar">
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
        { title: '标题', field: 'title', minWidth: 200 },
        { title: '版块', field: 'category_name', align: 'center', width: 120 },
        { title: '回复', field: 'reply_count', align: 'center', width: 70 },
        { title: '浏览', field: 'view_count', align: 'center', width: 70 },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#topic-status-tpl' },
        { title: '创建时间', field: 'created_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#topic-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#topic-table',
        url: '/user/cmspro/forum/api/topics',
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

    form.on('submit(topic-query)', function(data) {
        table.reload('topic-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: [
                    { title: '编辑', id: 'edit' },
                    { title: '删除', id: 'del' }
                ],
                click: function(menudata) {
                    if (menudata.id === 'edit') {
                        window.editTopic(obj);
                    } else if (menudata.id === 'del') {
                        window.removeTopic(obj);
                    }
                }
            });
        }
    });

    window.editTopic = function(obj) {
        window.open('/forum/t/' + obj.data.id + '/edit', '_blank');
    };

    window.removeTopic = function(obj) {
        layer.confirm('确定要删除该帖子？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/user/cmspro/forum/api/topics/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('topic-table');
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
