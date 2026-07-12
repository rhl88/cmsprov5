<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>特殊排班管理</title>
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
                    <div class="layui-col-md2">
                        <select name="doctor_id" id="search-doctor" lay-search>
                            <option value="">全部医生</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <input type="text" name="schedule_date_start" id="schedule_date_start" placeholder="开始日期" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <input type="text" name="schedule_date_end" id="schedule_date_end" placeholder="结束日期" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md1">
                        <select name="type" id="search-type">
                            <option value="">全部类型</option>
                            <option value="1">加班</option>
                            <option value="2">替班</option>
                            <option value="3">临时调整</option>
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
            <table id="special-schedule-table" lay-filter="special-schedule-table"></table>
        </div>
    </div>

    <script type="text/html" id="special-schedule-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增特殊排班
        </button>
    </script>

    <script type="text/html" id="special-schedule-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="special-schedule-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="special-schedule-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    <script type="text/html" id="special-schedule-type-tpl">
        {{# var typeMap = {1:'加班', 2:'替班', 3:'临时调整'}; }}{{ typeMap[d.type] || '未知' }}
    </script>
    <script type="text/html" id="special-schedule-slots-tpl">
        {{# var slots = d.time_slots || []; if(slots.length === 0){ }}未配置{{# }else{ }}{{# slots.forEach(function(s, i){ }}{{ i > 0 ? '；' : '' }}{{ s.start_time }}-{{ s.end_time }}({{ s.max_appointments }}号){{# }); }}{{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common', 'dropdown', 'laydate'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;
        var laydate = layui.laydate;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        laydate.render({ elem: '#schedule_date_start', type: 'date' });
        laydate.render({ elem: '#schedule_date_end', type: 'date' });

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

        // 机构变更时加载医生
        form.on('select(search-institution)', function(data) {
            if (!data.value) { $('#search-doctor').html('<option value="">全部医生</option>'); form.render('select'); return; }
            $.ajax({
                url: '/admin/cmspro/appointment/api/doctors?institution_id=' + data.value + '&per_page=200',
                type: 'GET', dataType: 'json',
                success: function(res) {
                    var html = '<option value="">全部医生</option>';
                    if (res.code === 0 && res.data && res.data.items) {
                        res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                    }
                    $('#search-doctor').html(html);
                    form.render('select');
                }
            });
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '机构', field: 'institution_name', align: 'center', width: 140 },
            { title: '医生', field: 'doctor_name', align: 'center', width: 100 },
            { title: '科室', field: 'department_name', align: 'center', width: 120 },
            { title: '排班日期', field: 'schedule_date', align: 'center', width: 120, sort: true },
            { title: '类型', field: 'type', align: 'center', width: 100, templet: '#special-schedule-type-tpl' },
            { title: '时段配置', field: 'time_slots', align: 'center', minWidth: 200, templet: '#special-schedule-slots-tpl' },
            { title: '备注', field: 'remark', align: 'center', minWidth: 120 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#special-schedule-status-tpl' },
            { title: '操作', toolbar: '#special-schedule-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#special-schedule-table',
            url: '/admin/cmspro/appointment/api/special-schedules',
            page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
            cols: cols, skin: false, toolbar: '#special-schedule-toolbar',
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
            table.reload('special-schedule-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        form.on('switch(special-schedule-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/appointment/api/special-schedules/' + id + '/status',
                type: 'PUT', dataType: 'json', contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) { layer.msg('状态更新成功', { icon: 1, time: 1000 }); }
                    else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
                },
                error: function() { layer.msg('请求失败', { icon: 2, time: 1000 }); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            });
        });

        table.on('toolbar(special-schedule-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({ type: 2, title: '新增特殊排班', shade: 0.1, area: ['600px', '600px'], content: '/admin/cmspro/appointment/special-schedules/form' });
            } else if (obj.event === 'refresh') { table.reload('special-schedule-table'); }
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this, show: true, align: 'right',
                    data: [{ title: '编辑', id: 'edit' }, { title: '删除', id: 'del' }],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            layer.open({ type: 2, title: '编辑特殊排班', shade: 0.1, area: ['600px', '600px'], content: '/admin/cmspro/appointment/special-schedules/form?id=' + obj.data.id });
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该特殊排班？', { icon: 3, title: '操作提示', btn: ['确定', '取消'] }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/special-schedules/' + obj.data.id,
                                    type: 'DELETE', dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('删除成功', { icon: 1, time: 1000 }, function() { table.reload('special-schedule-table'); }); }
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
