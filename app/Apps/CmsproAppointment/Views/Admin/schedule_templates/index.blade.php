<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>排班模板管理</title>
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
                    <div class="layui-col-md2">
                        <select name="institution_id" id="search-institution" lay-filter="search-institution" lay-search>
                            <option value="">全部机构</option>
                        </select>
                    </div>
                    <div class="layui-col-md4">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="search"><i class="layui-icon layui-icon-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="template-table" lay-filter="template-table"></table>
        </div>
    </div>

    <script type="text/html" id="template-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增模板
        </button>
    </script>

    <script type="text/html" id="template-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="template-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="template-status" {{ d.status == 1 ? 'checked' : '' }} />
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
            { title: '模板名称', field: 'name', align: 'center', minWidth: 160 },
            { title: '所属机构', field: 'institution_name', align: 'center', width: 180 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#template-status-tpl' },
            { title: '操作', toolbar: '#template-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#template-table',
            url: '/admin/cmspro/appointment/api/schedule-templates',
            page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
            cols: cols, skin: false, toolbar: '#template-toolbar',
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
            table.reload('template-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        form.on('switch(template-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/appointment/api/schedule-templates/' + id + '/status',
                type: 'PUT', dataType: 'json', contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) { layer.msg('状态更新成功', { icon: 1, time: 1000 }); }
                    else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
                },
                error: function() { layer.msg('请求失败', { icon: 2, time: 1000 }); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            });
        });

        table.on('toolbar(template-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({ type: 2, title: '新增排班模板', shade: 0.1, area: ['750px', '700px'], content: '/admin/cmspro/appointment/schedule-templates/form' });
            } else if (obj.event === 'refresh') { table.reload('template-table'); }
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this, show: true, align: 'right',
                    data: [{ title: '编辑', id: 'edit' }, { title: '应用', id: 'apply' }, { title: '删除', id: 'del' }],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            layer.open({ type: 2, title: '编辑排班模板', shade: 0.1, area: ['750px', '700px'], content: '/admin/cmspro/appointment/schedule-templates/form?id=' + obj.data.id });
                        } else if (menudata.id === 'apply') {
                            openApplyDialog(obj.data);
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该排班模板？', { icon: 3, title: '操作提示', btn: ['确定', '取消'] }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/schedule-templates/' + obj.data.id,
                                    type: 'DELETE', dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('删除成功', { icon: 1, time: 1000 }, function() { table.reload('template-table'); }); }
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

        // 应用模板弹窗
        function openApplyDialog(templateData) {
            layer.open({
                type: 1, title: '应用模板 - ' + templateData.name, shade: 0.1, area: ['500px', '440px'],
                content: '<form class="layui-form" lay-filter="apply-form" style="padding:20px;">' +
                    '<div class="layui-form-item"><label class="layui-form-label">机构</label><div class="layui-input-block"><select id="apply-institution" name="institution_id" lay-verify="required" lay-filter="apply-institution"><option value="">请选择</option></select></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">医生</label><div class="layui-input-block"><select id="apply-doctor" name="doctor_id" lay-verify="required"><option value="">请选择</option></select></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">科室</label><div class="layui-input-block"><select id="apply-department" name="department_id" lay-verify="required"><option value="">请选择</option></select></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">开始日期</label><div class="layui-input-block"><input type="text" id="apply-start" name="start_date" lay-verify="required" placeholder="开始日期" class="layui-input" autocomplete="off"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">结束日期</label><div class="layui-input-block"><input type="text" id="apply-end" name="end_date" lay-verify="required" placeholder="结束日期" class="layui-input" autocomplete="off"></div></div>' +
                    '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btn-apply-submit">应用模板</button></div>' +
                    '</form>'
            });
            layui.use('laydate', function() {
                var laydate = layui.laydate;
                laydate.render({ elem: '#apply-start', type: 'date' });
                laydate.render({ elem: '#apply-end', type: 'date' });
            });
            // 加载机构下拉
            $.ajax({
                url: '/admin/cmspro/appointment/api/institutions/all',
                type: 'GET', dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var html = '<option value="">请选择</option>';
                        res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        $('#apply-institution').html(html);
                        form.render('select');
                    }
                }
            });
            form.on('select(apply-institution)', function(data) {
                $('#apply-doctor').html('<option value="">请选择</option>');
                $('#apply-department').html('<option value="">请选择</option>');
                if (!data.value) { form.render('select'); return; }
                $.ajax({
                    url: '/admin/cmspro/appointment/api/doctors?institution_id=' + data.value + '&per_page=200',
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        var html = '<option value="">请选择</option>';
                        if (res.code === 0 && res.data && res.data.items) {
                            res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        }
                        $('#apply-doctor').html(html);
                        form.render('select');
                    }
                });
                $.ajax({
                    url: '/admin/cmspro/appointment/api/departments?institution_id=' + data.value + '&per_page=200',
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        var html = '<option value="">请选择</option>';
                        if (res.code === 0 && res.data && res.data.items) {
                            res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        }
                        $('#apply-department').html(html);
                        form.render('select');
                    }
                });
            });
            $('#btn-apply-submit').on('click', function() {
                var formData = {
                    doctor_id: $('#apply-doctor').val(),
                    department_id: $('#apply-department').val(),
                    start_date: $('#apply-start').val(),
                    end_date: $('#apply-end').val()
                };
                if (!formData.doctor_id || !formData.department_id || !formData.start_date || !formData.end_date) {
                    layer.msg('请填写完整信息', { icon: 2, time: 1000 }); return;
                }
                var loading = layer.load();
                $.ajax({
                    url: '/admin/cmspro/appointment/api/schedule-templates/' + templateData.id + '/apply',
                    type: 'POST', dataType: 'json', contentType: 'application/json',
                    data: JSON.stringify(formData),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('应用完成，新增' + res.data.created + '条，跳过' + res.data.skipped + '条', { icon: 1, time: 2000 }, function() {
                                layer.closeAll();
                            });
                        } else { layer.msg(res.message || '操作失败', { icon: 2, time: 1500 }); }
                    },
                    error: function() { layer.close(loading); layer.msg('请求失败', { icon: 2, time: 1500 }); }
                });
            });
        }
    });
</script>
</body>
</html>
