<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>宝箱配置</title>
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
            <form class="layui-form" lay-filter="treasureSearch">
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="treasure-query">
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
            <table id="treasure-table" lay-filter="treasure-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="treasure-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add">
        <i class="layui-icon layui-icon-add-1"></i> 新增
    </button>
</script>

@verbatim
<script type="text/html" id="treasure-status-tpl">
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="treasure-status" {{ d.status == 1 ? 'checked' : '' }} />
</script>
@endverbatim

<script type="text/html" id="treasure-bar">
    <div class="layui-btn-container">
        <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
    </div>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var dropdown = layui.dropdown;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '宝箱', field: 'name', align: 'center', minWidth: 140, templet: function(d) {
            var typeMap = { '铜': 'copper', '银': 'silver', '金': 'gold', '钻石': 'diamond' };
            var type = 'gold';
            for (var k in typeMap) { if (d.name && d.name.indexOf(k) !== -1) { type = typeMap[k]; break; } }
            var colorMap = { copper: '#cd7f32', silver: '#a8a8a8', gold: '#daa520', diamond: '#5bb8d0' };
            var bgMap = { copper: '#fdf2e9', silver: '#f5f5f5', gold: '#fff8e1', diamond: '#e0f7fa' };
            var c = colorMap[type] || '#daa520';
            var bg = bgMap[type] || '#fff8e1';
            return '<span style="display:inline-flex;align-items:center;gap:6px;">'
                + '<span style="display:inline-block;width:28px;height:28px;border-radius:6px;background:' + c + ';box-shadow:0 2px 6px ' + c + '44;position:relative;">'
                + '<span style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:10px;height:10px;background:linear-gradient(135deg,#fff,#ffe082);border-radius:50%;border:1.5px solid ' + c + ';"></span>'
                + '</span>'
                + '<span style="font-weight:600;color:#333;">' + d.name + '</span>'
                + '</span>';
        }},
        { title: '积分范围', field: 'min_points', align: 'center', width: 130, templet: function(d) {
            return '<span style="font-weight:600;color:#e6a23c;">' + d.min_points + ' ~ ' + d.max_points + '</span>';
        }},
        { title: '触发概率', field: 'probability', align: 'center', width: 160, templet: function(d) {
            var pct = parseFloat(d.probability) || 0;
            var barColor = pct >= 50 ? '#67c23a' : pct >= 20 ? '#e6a23c' : '#f56c6c';
            return '<div style="display:flex;align-items:center;gap:8px;justify-content:center;">'
                + '<div style="flex:1;max-width:80px;height:8px;background:#f0f0f0;border-radius:4px;overflow:hidden;">'
                + '<div style="width:' + Math.min(pct, 100) + '%;height:100%;background:' + barColor + ';border-radius:4px;transition:width 0.3s;"></div>'
                + '</div>'
                + '<span style="font-weight:600;color:' + barColor + ';min-width:45px;text-align:right;">' + pct + '%</span>'
                + '</div>';
        }},
        { title: '排序', field: 'sort', align: 'center', width: 70, sort: true },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#treasure-status-tpl' },
        { title: '更新时间', field: 'update_time', align: 'center', width: 160 },
        { title: '操作', toolbar: '#treasure-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#treasure-table',
        url: '/admin/cmspro/signin/api/treasures',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#treasure-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                "code": res.code === 0 ? 0 : 1,
                "msg": res.message || "",
                "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                "data": res.data ? res.data.items : []
            };
        }
    });

    // 状态切换
    form.on('switch(treasure-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/cmspro/signin/api/treasures/' + id + '/status',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('状态更新成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2, time: 1000 });
                $(obj.elem).prop('checked', !obj.elem.checked);
                form.render();
            }
        });
    });

    // 搜索
    form.on('submit(treasure-query)', function(data) {
        table.reload('treasure-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    // 工具栏事件
    table.on('toolbar(treasure-table)', function(obj) {
        if (obj.event === 'add') {
            window.add();
        } else if (obj.event === 'refresh') {
            table.reload('treasure-table');
        }
    });

    // 操作列事件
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
                        window.edit(obj);
                    } else if (menudata.id === 'del') {
                        window.remove(obj);
                    }
                }
            });
        }
    });

    // 新增
    window.add = function() {
        layer.open({
            type: 2,
            title: '新增宝箱',
            shade: 0.1,
            area: ['550px', '550px'],
            content: '/admin/cmspro/signin/treasures/form'
        });
    };

    // 编辑
    window.edit = function(obj) {
        layer.open({
            type: 2,
            title: '编辑宝箱：' + obj.data.name,
            shade: 0.1,
            area: ['550px', '550px'],
            content: '/admin/cmspro/signin/treasures/form?id=' + obj.data.id
        });
    };

    // 删除
    window.remove = function(obj) {
        layer.confirm('确定要删除该宝箱配置？', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/signin/api/treasures/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('treasure-table');
                        });
                    } else {
                        layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                }
            });
        });
    };
});
</script>
</body>
</html>
