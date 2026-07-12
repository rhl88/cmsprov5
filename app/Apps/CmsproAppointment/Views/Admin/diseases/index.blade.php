<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>疾病管理</title>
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
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3">
                        <input type="text" name="keyword" placeholder="疾病名称" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <select name="institution_id" id="search-institution" lay-search>
                            <option value="">全部机构</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">启用</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                    <div class="layui-col-md3">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="search"><i class="layui-icon layui-icon-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="disease-table" lay-filter="disease-table"></table>
        </div>
    </div>

    <script type="text/html" id="disease-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="disease-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="disease-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="disease-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        // 加载机构下拉
        $.ajax({
            url: '/admin/cmspro/appointment/api/institutions/all',
            type: 'GET', dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    var html = '<option value="">全部机构</option>';
                    res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                    $('#search-institution').html(html);
                    form.render('select');
                }
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '疾病名称', field: 'name', align: 'center', minWidth: 160 },
            { title: '所属机构', field: 'institution_name', align: 'center', width: 160 },
            { title: '排序', field: 'sort', align: 'center', width: 80, sort: true },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#disease-status-tpl' },
            { title: '操作', toolbar: '#disease-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#disease-table',
            url: '/admin/cmspro/appointment/api/diseases',
            page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
            cols: cols, skin: false, toolbar: '#disease-toolbar',
            defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(search)', function(data) {
            table.reload('disease-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        form.on('switch(disease-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/appointment/api/diseases/' + id + '/status',
                type: 'PUT', dataType: 'json', contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) { layer.msg('状态更新成功', { icon: 1, time: 1000 }); }
                    else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
                },
                error: function() { layer.msg('请求失败', { icon: 2, time: 1000 }); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            });
        });

        table.on('toolbar(disease-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({ type: 2, title: '新增疾病', shade: 0.1, area: ['500px', '336px'], content: '/admin/cmspro/appointment/diseases/form' });
            } else if (obj.event === 'refresh') { table.reload('disease-table'); }
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this, show: true, align: 'right',
                    data: [{ title: '编辑', id: 'edit' }, { title: '删除', id: 'del' }],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            layer.open({ type: 2, title: '编辑疾病：' + obj.data.name, shade: 0.1, area: ['500px', '336px'], content: '/admin/cmspro/appointment/diseases/form?id=' + obj.data.id });
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该疾病？', { icon: 3, title: '操作提示', btn: ['确定', '取消'] }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/diseases/' + obj.data.id,
                                    type: 'DELETE', dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('删除成功', { icon: 1, time: 1000 }, function() { table.reload('disease-table'); }); }
                                        else { layer.msg(res.message || '删除失败', { icon: 2, time: 1000 }); }
                                    },
                                    error: function() { layer.close(loading); layer.msg('请求失败', { icon: 2, time: 1000 }); }
                                });
                            });
                        }
                    }
                });
            }
        });
    });
</script>
</body>
</html>
