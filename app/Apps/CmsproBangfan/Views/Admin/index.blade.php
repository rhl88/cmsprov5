<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>邦.藩 - 项目管理</title>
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
                    <label class="layui-form-label">关键词</label>
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="名称/域名/标语" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部</option>
                            <option value="1">已上线</option>
                            <option value="0">敬请期待</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button lay-submit lay-filter="project-query" class="layui-btn layui-btn-sm">
                        <i class="fa fa-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary">
                        <i class="fa fa-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="project-table" lay-filter="project-table"></table>
        </div>
    </div>
</div>

@verbatim
<script type="text/html" id="status-tpl">
    {{# if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">已上线</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">敬请期待</span>
    {{# } }}
</script>

<script type="text/html" id="featured-tpl">
    {{# if(d.featured == 1){ }}
    <span class="layui-badge layui-bg-orange">精选</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">普通</span>
    {{# } }}
</script>

<script type="text/html" id="icon-tpl">
    {{# if(d.icon){ }}
    <i class="fa fa-{{ d.icon.toLowerCase() }}" style="font-size:18px;color:#c8924a;"></i>
    {{# } else { }}
    <i class="fa fa-cube" style="font-size:18px;color:#999;"></i>
    {{# } }}
</script>
@endverbatim

<script type="text/html" id="toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add">
        <i class="fa fa-plus"></i> 新增项目
    </button>
</script>

@verbatim
<script type="text/html" id="bar">
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="featured">切换精选</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
</script>
@endverbatim

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 渲染表格
    table.render({
        elem: '#project-table',
        url: '/api/admin/bangfan/projects',
        skin: false,
        defaultToolbar: ['refresh'],
        toolbar: '#toolbar',
        cols: [[
            {field: 'id', title: 'ID', width: 70, sort: true},
            {field: 'icon', title: '图标', width: 70, toolbar: '#icon-tpl', align: 'center'},
            {field: 'name', title: '项目名称', width: 140},
            {field: 'domain', title: '域名', width: 160},
            {field: 'tagline', title: '标语', minWidth: 180},
            {field: 'platforms', title: '平台', width: 130},
            {field: 'status', title: '状态', width: 100, toolbar: '#status-tpl', align: 'center'},
            {field: 'featured', title: '精选', width: 90, toolbar: '#featured-tpl', align: 'center'},
            {field: 'sort', title: '排序', width: 80, sort: true},
            {field: 'create_time', title: '创建时间', width: 170},
            {fixed: 'right', title: '操作', toolbar: '#bar', width: 200, align: 'center'}
        ]],
        parseData: function(res) {
            return {
                "code": res.code === 0 ? 0 : 1,
                "msg": res.message || "",
                "count": res.data ? res.data.length : 0,
                "data": res.data || []
            };
        },
        page: false
    });

    // 搜索
    form.on('submit(project-query)', function(data){
        table.reload('project-table', {
            where: data.field,
            page: {curr: 1}
        });
        return false;
    });

    // 工具栏事件
    table.on('toolbar(project-table)', function(obj){
        if(obj.event === 'add'){
            layer.open({
                type: 2,
                title: '新增项目',
                shade: 0.1,
                area: ['700px', '90vh'],
                content: '/admin/cmspro/bangfan/create'
            });
        }
    });

    // 行操作事件
    table.on('tool(project-table)', function(obj){
        var data = obj.data;

        if(obj.event === 'edit'){
            layer.open({
                type: 2,
                title: '编辑项目 - ' + data.name,
                shade: 0.1,
                area: ['700px', '90vh'],
                content: '/admin/cmspro/bangfan/' + data.id + '/edit'
            });
        }

        if(obj.event === 'featured'){
            $.ajax({
                url: '/api/admin/bangfan/projects/' + data.id + '/featured',
                type: 'PUT',
                success: function(res){
                    if(res.code === 0){
                        layer.msg(res.message, {icon: 1});
                        table.reload('project-table');
                    } else {
                        layer.msg(res.message || '操作失败', {icon: 2});
                    }
                },
                error: function(){
                    layer.msg('请求失败', {icon: 2});
                }
            });
        }

        if(obj.event === 'del'){
            layer.confirm('确定删除项目「' + data.name + '」？此操作不可恢复。', function(index){
                $.ajax({
                    url: '/api/admin/bangfan/projects/' + data.id,
                    type: 'DELETE',
                    success: function(res){
                        if(res.code === 0){
                            layer.msg('删除成功', {icon: 1});
                            obj.del();
                        } else {
                            layer.msg(res.message || '删除失败', {icon: 2});
                        }
                    },
                    error: function(){
                        layer.msg('请求失败', {icon: 2});
                    }
                });
                layer.close(index);
            });
        }
    });
});
</script>
</body>
</html>
