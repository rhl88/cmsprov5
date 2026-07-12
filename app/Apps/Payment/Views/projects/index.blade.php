<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>项目列表</title>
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
            <form class="layui-form" lay-filter="projectFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">项目名称</label>
                        <div class="layui-input-inline" style="width:180px;">
                            <input type="text" name="name" placeholder="项目名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">编码</label>
                        <div class="layui-input-inline" style="width:150px;">
                            <input type="text" name="code" placeholder="项目编码" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">审核状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="review_status">
                                <option value="">全部</option>
                                <option value="0">待审核</option>
                                <option value="1">已通过</option>
                                <option value="2">已拒绝</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="project-table" lay-filter="project-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="project-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增项目</button>
</script>

<script type="text/html" id="project-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="project-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="project-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="project-review-status-tpl">
@verbatim
{{# if(d.review_status === null || d.review_status === undefined){ }}
    <span class="layui-badge layui-bg-green">已通过</span>
{{# } else if(d.review_status == 0){ }}
    <span class="layui-badge layui-bg-blue">待审核</span>
{{# } else if(d.review_status == 1){ }}
    <span class="layui-badge layui-bg-green">已通过</span>
{{# } else if(d.review_status == 2){ }}
    <span class="layui-badge layui-bg-red">已拒绝</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="project-bar">
@verbatim
{{# if(d.review_status == 0){ }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="approve">通过</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="reject">拒绝</a>
{{# } else { }}
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
    {{# if(d.review_remark){ }}
    <a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="viewRemark">备注</a>
    {{# } }}
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '编码', field: 'code'},
        { title: '名称', field: 'name', minWidth: 120 },
        { title: '通知地址', field: 'notify_url', minWidth: 180 },
        { title: '审核状态', field: 'review_status', align: 'center', width: 100, templet: '#project-review-status-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#project-status-tpl' },
        { title: '操作', toolbar: '#project-bar', align: 'center', width: 220, fixed: 'right' }
    ]];

    table.render({
        elem: '#project-table',
        url: '/admin/payment/api/projects',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#project-toolbar',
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

    form.on('switch(project-status)', function(obj) {
        var id = this.value;
        var rowData = table.cache['project-table'];
        var currentData = null;
        for (var i = 0; i < (rowData || []).length; i++) {
            if (rowData[i] && rowData[i].id == id) {
                currentData = rowData[i];
                break;
            }
        }
        if (currentData && currentData.review_status === 0) {
            layer.msg('仅已通过审核的项目可切换状态', {icon:0});
            $(obj.elem).prop('checked', !obj.elem.checked);
            form.render();
            return;
        }
        $.ajax({
            url: '/admin/payment/api/projects/' + id + '/status',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
        });
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('project-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(project-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({ type:2, title:'新增项目', shade:0.1, area:['700px','420px'], content:'/admin/payment/projects/form' });
        } else if (obj.event === 'refresh') {
            table.reload('project-table');
        }
    });

    table.on('tool(project-table)', function(obj) {
        if (obj.event === 'approve') {
            layer.prompt({ formType:2, title:'审核备注（可选）', area:['400px','150px'] }, function(value, idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/payment/api/projects/' + obj.data.id + '/approve',
                    type: 'POST',
                    data: { remark: value || '' },
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('审核通过', {icon:1}, function(){ table.reload('project-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'reject') {
            layer.prompt({ formType:2, title:'拒绝原因（必填）', area:['400px','150px'] }, function(value, idx) {
                if (!value || !value.trim()) { layer.msg('请填写拒绝原因', {icon:0}); return; }
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/payment/api/projects/' + obj.data.id + '/reject',
                    type: 'POST',
                    data: { remark: value },
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('已拒绝', {icon:1}, function(){ table.reload('project-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'viewRemark') {
            layer.alert(obj.data.review_remark || '无备注', { title:'审核备注', icon:0 });
        } else if (obj.event === 'edit') {
            layer.open({ type:2, title:'编辑项目：'+obj.data.name, shade:0.1, area:['700px','420px'], content:'/admin/payment/projects/form?id='+obj.data.id });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此项目？删除后不可恢复！', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/payment/api/projects/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('project-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
