<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>关键词管理</title>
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
            <form class="layui-form" lay-filter="keywordFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="keyword" placeholder="关键词" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">分类</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="text" name="category" placeholder="分类" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="keyword-table" lay-filter="keyword-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="keyword-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增关键词</button>
</script>

<script type="text/html" id="keyword-status-tpl">
@verbatim
{{# if(d.status == 1){ }}<span class="layui-badge layui-bg-green">启用</span>{{# } else { }}<span class="layui-badge layui-bg-gray">禁用</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="keyword-bar">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#keyword-table',
        url: '/api/admin/cmspro/aistock/keywords',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '关键词', field: 'keyword', minWidth: 150 },
            { title: '分类', field: 'category', width: 120 },
            { title: '关联平台', field: 'platform_names', minWidth: 150 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#keyword-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#keyword-bar', align: 'center', width: 150, fixed: 'right' }
        ]],
        skin: false,
        toolbar: '#keyword-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('keyword-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(keyword-table)', function(obj) {
        if (obj.event === 'add') { openForm('新增关键词', ''); }
        else if (obj.event === 'refresh') { table.reload('keyword-table'); }
    });

    table.on('tool(keyword-table)', function(obj) {
        if (obj.event === 'edit') { openForm('编辑关键词', obj.data.id); }
        else if (obj.event === 'del') {
            layer.confirm('确定删除此关键词？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/api/admin/cmspro/aistock/keywords/' + obj.data.id, type: 'DELETE', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('keyword-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        }
    });

    function openForm(title, id) {
        // 先加载平台列表
        $.get('/api/admin/cmspro/aistock/platforms', { page:1, limit:100 }, function(platformRes) {
            var platforms = platformRes.data || [];
            var html = '<form class="layui-form" style="padding:20px;" id="keywordForm">';
            html += '<input type="hidden" name="id" value="' + id + '">';
            html += '<div class="layui-form-item"><label class="layui-form-label">关键词</label><div class="layui-input-block"><input type="text" name="keyword" required class="layui-input" placeholder="如：新能源汽车"></div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">分类</label><div class="layui-input-block"><input type="text" name="category" class="layui-input" placeholder="如：行业、概念、公司"></div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">关联平台</label><div class="layui-input-block"><select name="platform_ids" multiple>';
            platforms.forEach(function(p){ html += '<option value="'+p.id+'">'+p.name+'</option>'; });
            html += '</select><div class="layui-form-mid layui-word-aux">不选则所有平台</div></div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">状态</label><div class="layui-input-block"><select name="status"><option value="1">启用</option><option value="0">禁用</option></select></div></div>';
            html += '<div class="layui-form-item"><div class="layui-input-block"><button type="button" class="layui-btn" id="saveKeywordBtn">保存</button></div></div>';
            html += '</form>';

            layer.open({
                type: 1, title: title, area: ['500px', '400px'], content: html,
                success: function(layero, index) {
                    form.render();
                    if (id) {
                        $.get('/api/admin/cmspro/aistock/keywords', { page:1, limit:1000 }, function(res) {
                            var data = (res.data || []).find(function(item){ return item.id == id; });
                            if (data) {
                                form.val('keywordForm', { keyword: data.keyword, category: data.category, status: String(data.status) });
                                if (data.platform_ids) {
                                    var ids = String(data.platform_ids).split(',');
                                    layero.find('select[name="platform_ids"]').val(ids);
                                    form.render('select');
                                }
                            }
                        });
                    }
                    layero.find('#saveKeywordBtn').on('click', function(){
                        var formData = layero.find('#keywordForm').serialize();
                        var selectedIds = layero.find('select[name="platform_ids"]').val();
                        if (selectedIds && selectedIds.length > 0) {
                            formData += '&platform_ids=' + selectedIds.join(',');
                        } else {
                            formData += '&platform_ids=';
                        }
                        var formId = layero.find('input[name="id"]').val();
                        var url = '/api/admin/cmspro/aistock/keywords';
                        var method = 'POST';
                        if (formId) { url = '/api/admin/cmspro/aistock/keywords/' + formId; method = 'PUT'; }
                        $.ajax({
                            url: url, type: method, data: formData, dataType: 'json',
                            success: function(res) {
                                if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.close(index); table.reload('keyword-table'); }); }
                                else { layer.msg(res.message, {icon:2}); }
                            }
                        });
                    });
                }
            });
        });
    }
});
</script>
</body>
</html>
