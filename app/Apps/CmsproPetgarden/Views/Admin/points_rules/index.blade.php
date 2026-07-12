<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分规则管理</title>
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
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="规则名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="scope">
                        <option value="">全部范围</option>
                        <option value="school">学校</option>
                        <option value="family">家庭</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select name="type">
                        <option value="">全部类型</option>
                        <option value="add">增加</option>
                        <option value="reduce">扣除</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="rule-query">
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
            <table id="rule-table" lay-filter="rule-table"></table>
        </div>
    </div>

    <script type="text/html" id="rule-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="rule-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="rule-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="rule-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    <script type="text/html" id="rule-type-tpl">
        {{# if(d.type === 'add'){ }}
        <span class="layui-badge layui-bg-green">增加</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-red">扣除</span>
        {{# } }}
    </script>
    <script type="text/html" id="rule-scope-tpl">
        {{# if(d.scope === 'school'){ }}
        <span class="layui-badge layui-bg-blue">学校</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-orange">家庭</span>
        {{# } }}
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

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '规则名称', field: 'name', align: 'center', minWidth: 120 },
            { title: '类型', field: 'type', align: 'center', width: 90, templet: '#rule-type-tpl' },
            { title: '积分值', field: 'points', align: 'center', width: 90 },
            { title: '经验值', field: 'experience', align: 'center', width: 90 },
            { title: '心情值', field: 'happiness', align: 'center', width: 90 },
            { title: '范围', field: 'scope', align: 'center', width: 90, templet: '#rule-scope-tpl' },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#rule-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#rule-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#rule-table',
            url: '/admin/cmspro/petgarden/api/points-rules',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#rule-toolbar',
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

        form.on('switch(rule-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/points-rules/' + id + '/status',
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

        form.on('submit(rule-query)', function(data) {
            table.reload('rule-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        var ruleFormHtml = '<form class="layui-form" lay-filter="rule-form" style="padding:20px;">' +
            '<div class="layui-form-item"><label class="layui-form-label">规则名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="请输入规则名称" class="layui-input"></div></div>' +
            '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="type" lay-verify="required"><option value="add">增加</option><option value="reduce">扣除</option></select></div></div>' +
            '<div class="layui-form-item"><label class="layui-form-label">积分值</label><div class="layui-input-block"><input type="number" name="points" lay-verify="required|number" min="1" value="1" class="layui-input"></div></div>' +
            '<div class="layui-form-item"><label class="layui-form-label">经验值</label><div class="layui-input-block"><input type="number" name="experience" min="0" value="0" class="layui-input"></div></div>' +
            '<div class="layui-form-item"><label class="layui-form-label">心情值</label><div class="layui-input-block"><input type="number" name="happiness" min="0" value="0" class="layui-input"></div></div>' +
            '<div class="layui-form-item"><label class="layui-form-label">适用范围</label><div class="layui-input-block"><select name="scope" lay-verify="required"><option value="school">学校</option><option value="family">家庭</option></select></div></div>' +
            '<div class="layui-form-item"><label class="layui-form-label">描述</label><div class="layui-input-block"><textarea name="description" placeholder="规则描述" class="layui-textarea"></textarea></div></div>' +
            '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="rule-form-submit">提交</button></div>' +
            '</form>';

        table.on('toolbar(rule-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增积分规则',
                    shade: 0.1,
                    area: ['500px', '520px'],
                    content: ruleFormHtml
                });
                form.on('submit(rule-form-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/points-rules',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('rule-table');
                                });
                            } else {
                                layer.msg(res.message || '创建失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                    return false;
                });
            } else if (obj.event === 'refresh') {
                table.reload('rule-table');
            }
        });

        table.on('tool(rule-table)', function(obj) {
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
                            layer.open({
                                type: 1,
                                title: '编辑积分规则：' + obj.data.name,
                                shade: 0.1,
                                area: ['500px', '520px'],
                                content: ruleFormHtml
                            });
                            // 填充表单数据
                            form.val('rule-form', {
                                name: obj.data.name,
                                type: obj.data.type,
                                points: obj.data.points,
                                experience: obj.data.experience || 0,
                                happiness: obj.data.happiness || 0,
                                scope: obj.data.scope,
                                description: obj.data.description || ''
                            });
                            form.on('submit(rule-form-submit)', function(data) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/points-rules/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(data.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('rule-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '更新失败', { icon: 2, time: 1000 });
                                        }
                                    },
                                    error: function() {
                                        layer.msg('请求失败', { icon: 2, time: 1000 });
                                    }
                                });
                                return false;
                            });
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该积分规则？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/points-rules/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('rule-table');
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
                        }
                    }
                });
            }
        });
    });
</script>
</body>
</html>
