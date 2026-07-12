<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>升级包管理</title>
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
            <table id="pkg-table" lay-filter="pkg-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="pkg-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="upload"><i class="fa fa-upload"></i> 上传升级包</button>
    <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="refresh"><i class="fa fa-refresh"></i> 刷新</button>
</script>

<script type="text/html" id="pkg-source-tpl">
@verbatim
{{# if(d.source === 'local'){ }}
    <span class="layui-badge layui-bg-blue">本地上传</span>
{{# } else { }}
    <span class="layui-badge layui-bg-green">远程下载</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="pkg-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">可用</span>
{{# } else { }}
    <span class="layui-badge layui-bg-gray">禁用</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="pkg-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@verbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery', 'layer'], function(){
    var table = layui.table,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '源版本', field: 'from_version', width: 100 },
        { title: '目标版本', field: 'to_version', width: 100 },
        { title: '构建号', field: 'build', width: 100 },
        { title: '来源', field: 'source', align: 'center', width: 100, templet: '#pkg-source-tpl' },
        { title: '文件大小', field: 'package_size', width: 100, templet: function(d) { var s = d.package_size || 0; if(s < 1024) return s + 'B'; if(s < 1048576) return (s/1024).toFixed(1) + 'KB'; return (s/1048576).toFixed(1) + 'MB'; } },
        { title: '状态', field: 'status', align: 'center', width: 80, templet: '#pkg-status-tpl' },
        { title: '更新日志', field: 'changelog', minWidth: 200 },
        { title: '操作', toolbar: '#pkg-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    table.render({
        elem: '#pkg-table',
        url: '/admin/versionmgr/api/packages',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15 },
        cols: cols,
        toolbar: '#pkg-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    table.on('toolbar(pkg-table)', function(obj) {
        if (obj.event === 'upload') {
            layer.open({ type:2, title:'上传升级包', shade:0.1, area:['600px','444px'], content:'/admin/versionmgr/packages/upload' });
        } else if (obj.event === 'refresh') {
            table.reload('pkg-table');
        }
    });

    table.on('tool(pkg-table)', function(obj) {
        if (obj.event === 'del') {
            layer.confirm('确定删除此升级包？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/admin/versionmgr/api/packages/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('pkg-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        }
    });
});
</script>
</body>
</html>
