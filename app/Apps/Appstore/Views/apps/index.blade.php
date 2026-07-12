<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>市场应用列表</title>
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
            <form class="layui-form" lay-filter="appFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:180px;">
                            <input type="text" name="keyword" placeholder="应用名称/ID" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">分类</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="category_id" id="filterCategory">
                                <option value="">全部</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="0">下架</option>
                                <option value="1">上架</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="app-table" lay-filter="app-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="app-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增应用</button>
    <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="upload"><i class="fa fa-upload"></i> 上传应用包</button>
</script>

<script type="text/html" id="app-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="上架|下架" lay-filter="app-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="上架|下架" lay-filter="app-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="app-featured-tpl">
@verbatim
{{# if(d.is_featured == 1){ }}
    <span class="layui-badge layui-bg-orange">推荐</span>
{{# } else { }}
    <span class="layui-badge layui-bg-gray">普通</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="app-review-tpl">
@verbatim
{{# if(d.review_status === 'pending'){ }}
    <span class="layui-badge layui-bg-blue">待审核</span>
{{# } else if(d.review_status === 'approved'){ }}
    <span class="layui-badge layui-bg-green">已通过</span>
{{# } else if(d.review_status === 'rejected'){ }}
    <span class="layui-badge">已拒绝</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="app-price-tpl">
@verbatim
{{# if(d.price === 'free' || d.price === 0 || d.price === '0'){ }}
    <span style="color:#4caf50;">免费</span>
{{# } else { }}
    <span style="color:#ff9800;">{{ d.price }}</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="app-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="review">审核</a>
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="versions">版本</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'dropdown'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    $.get('/admin/appstore/api/categories', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(c) {
                $('#filterCategory').append('<option value="'+c.id+'">'+c.name+'</option>');
            });
            form.render('select');
        }
    });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '应用ID', field: 'app_id', width: 120 },
        { title: '名称', field: 'name', minWidth: 120 },
        { title: '作者', field: 'author', width: 100 },
        { title: '最新版本', field: 'latest_version', align: 'center', width: 100 },
        { title: '价格', field: 'price', align: 'center', width: 80, templet: '#app-price-tpl' },
        { title: '分成', field: 'platform_rate', align: 'center', width: 70, templet: function(d){ return d.platform_rate !== null && d.platform_rate !== '' ? d.platform_rate + '%' : '<span style="color:#999;">默认</span>'; }},
        { title: '下载量', field: 'downloads', align: 'center', width: 90 },
        { title: '评分', field: 'rating', align: 'center', width: 70 },
        { title: '推荐', field: 'is_featured', align: 'center', width: 80, templet: '#app-featured-tpl' },
        { title: '审核', field: 'review_status', align: 'center', width: 90, templet: '#app-review-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#app-status-tpl' },
        { title: '操作', toolbar: '#app-bar', align: 'center', width: 260, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#app-table',
        url: '/admin/appstore/api/apps',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#app-toolbar',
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

    form.on('switch(app-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/appstore/api/apps/' + id,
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
        table.reload('app-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(app-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({ type:2, title:'新增应用', shade:0.1, area:['600px','550px'], content:'/admin/appstore/apps/form' });
        } else if (obj.event === 'upload') {
            layer.open({ type:2, title:'上传应用包', shade:0.1, area:['600px','500px'], content:'/admin/appstore/apps/form?upload=1' });
        } else if (obj.event === 'refresh') {
            table.reload('app-table');
        }
    });

    table.on('tool(app-table)', function(obj) {
        if (obj.event === 'edit') {
            layer.open({ type:2, title:'编辑应用：'+obj.data.name, shade:0.1, area:['600px','550px'], content:'/admin/appstore/apps/form?id='+obj.data.id });
        } else if (obj.event === 'review') {
            layer.open({
                type: 1,
                title: '审核应用：' + obj.data.name,
                area: ['450px', '300px'],
                content: '<div style="padding:20px;">'
                    + '<div style="margin-bottom:15px;"><strong>应用：</strong>' + obj.data.name + ' (' + obj.data.app_id + ')</div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">审核备注</label><div class="layui-input-block"><textarea id="reviewNote" placeholder="拒绝时请填写原因" class="layui-textarea" style="height:80px;"></textarea></div></div>'
                    + '<div style="text-align:center;margin-top:15px;">'
                    + '<button class="layui-btn" id="btnApprove">通过</button> '
                    + '<button class="layui-btn layui-btn-danger" id="btnReject">拒绝</button>'
                    + '</div></div>',
                success: function(layero) {
                    layero.find('#btnApprove').on('click', function() {
                        $.ajax({ url:'/admin/appstore/api/apps/'+obj.data.id+'/review', type:'PUT', contentType:'application/json', data:JSON.stringify({action:'approve'}),
                            success: function(res) { if(res.code===0){layer.msg('审核通过',{icon:1},function(){layer.closeAll();table.reload('app-table');});}else{layer.msg(res.message,{icon:2});} }
                        });
                    });
                    layero.find('#btnReject').on('click', function() {
                        var note = layero.find('#reviewNote').val();
                        if(!note){layer.msg('请填写拒绝原因',{icon:2});return;}
                        $.ajax({ url:'/admin/appstore/api/apps/'+obj.data.id+'/review', type:'PUT', contentType:'application/json', data:JSON.stringify({action:'reject',review_note:note}),
                            success: function(res) { if(res.code===0){layer.msg('已拒绝',{icon:1},function(){layer.closeAll();table.reload('app-table');});}else{layer.msg(res.message,{icon:2});} }
                        });
                    });
                }
            });
        } else if (obj.event === 'versions') {
            layer.open({ type:2, title:'版本管理：'+obj.data.name, shade:0.1, area:['90%','85%'], content:'/admin/appstore/versions/'+obj.data.app_id });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此应用及其所有版本？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/appstore/api/apps/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('app-table'); }); }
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
