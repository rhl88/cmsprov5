<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>奖励配置</title>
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
            <form class="layui-form" lay-filter="rewardSearch">
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="reward-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
                <div class="layui-inline" style="float:right;">
                    <button type="button" class="layui-btn layui-btn-md layui-btn-normal" id="btnSigninConfig">
                        <i class="fa fa-cog"></i> 签到配置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="reward-table" lay-filter="reward-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="reward-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增</button>
</script>

@verbatim
<script type="text/html" id="reward-status-tpl">
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="reward-status" {{ d.status === 1 ? 'checked' : '' }} />
</script>
@endverbatim

@verbatim
<script type="text/html" id="reward-bar">
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
</script>
@endverbatim

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center',  sort: true },
        { title: '连续天数', field: 'day', align: 'center',  sort: true },
        { title: '奖励积分', field: 'points', align: 'center'},
        { title: '积分类型ID', field: 'points_type_id', align: 'center' },
        { title: '排序', field: 'sort', align: 'center', sort: true },
        { title: '状态', field: 'status', align: 'center', templet: '#reward-status-tpl' },
        { title: '操作', toolbar: '#reward-bar', align: 'center',  fixed: 'right' }
    ]];

    table.render({
        elem: '#reward-table',
        url: '/admin/cmspro/signin/api/rewards',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#reward-toolbar',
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
    form.on('switch(reward-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/cmspro/signin/api/rewards/' + id + '/status',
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

    // 签到配置弹窗
    $('#btnSigninConfig').on('click', function() {
        layer.open({
            type: 1,
            title: '签到配置',
            shade: 0.1,
            area: ['420px', '220px'],
            content: '<div style="padding:20px 30px 0;">'
                + '<form class="layui-form" lay-filter="signinConfigForm">'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label">积分类型</label>'
                + '<div class="layui-input-block">'
                + '<select name="points_type_id" id="cfgPointsTypeId" lay-filter="cfgPointsTypeId">'
                + '</select>'
                + '</div>'
                + '</div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:20px;">'
                + '<button type="button" class="layui-btn" id="btnSaveConfig">保存</button>'
                + '</div>'
                + '</form>'
                + '</div>',
            success: function(layero) {
                // 加载当前配置
                $.get('/admin/cmspro/signin/api/rewards/config', function(cfgRes) {
                    var currentTypeId = 0;
                    if (cfgRes.code === 0 && cfgRes.data) {
                        currentTypeId = cfgRes.data.points_type_id || 0;
                    }
                    // 加载积分类型列表
                    $.get('/admin/points/api/types/all', function(typeRes) {
                        if (typeRes.code === 0 && typeRes.data) {
                            var html = '';
                            for (var i = 0; i < typeRes.data.length; i++) {
                                var t = typeRes.data[i];
                                var selected = (t.id === currentTypeId) ? ' selected' : '';
                                html += '<option value="' + t.id + '"' + selected + '>' + t.name + '（' + t.code + '）</option>';
                            }
                            $('#cfgPointsTypeId').html(html);
                            form.render('select', 'signinConfigForm');
                        }
                    });
                });
            }
        });
    });

    // 保存签到配置（事件委托，因为弹窗内容是动态的）
    $(document).on('click', '#btnSaveConfig', function() {
        var pointsTypeId = $('#cfgPointsTypeId').val();
        $.ajax({
            url: '/admin/cmspro/signin/api/rewards/config',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ points_type_id: parseInt(pointsTypeId) }),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('配置保存成功', { icon: 1, time: 1000 });
                    layer.closeAll();
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    // 搜索
    form.on('submit(reward-query)', function(data) {
        table.reload('reward-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    // 工具栏事件
    table.on('toolbar(reward-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({
                type: 2,
                title: '新增奖励配置',
                shade: 0.1,
                area: ['550px', '500px'],
                content: '/admin/cmspro/signin/rewards/form'
            });
        } else if (obj.event === 'refresh') {
            table.reload('reward-table');
        }
    });

    // 操作列事件
    table.on('tool(reward-table)', function(obj) {
        if (obj.event === 'edit') {
            layer.open({
                type: 2,
                title: '编辑奖励配置',
                shade: 0.1,
                area: ['550px', '500px'],
                content: '/admin/cmspro/signin/rewards/form?id=' + obj.data.id
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此奖励配置？', { icon: 3 }, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/cmspro/signin/api/rewards/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1 }, function() {
                                table.reload('reward-table');
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() {
                        layer.close(loadIdx);
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
            });
        }
    });
});
</script>
</body>
</html>
