<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>宠物管理</title>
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
                        <input type="text" name="keyword" placeholder="宠物名称/学生名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">活跃</option>
                            <option value="0">休息</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="pet_source">
                            <option value="">全部来源</option>
                            <option value="school">学校</option>
                            <option value="family">家庭</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="type_id" placeholder="宠物类型ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="pet-query">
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
            <table id="pet-table" lay-filter="pet-table"></table>
        </div>
    </div>

    <script type="text/html" id="pet-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="pet-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="pet-student-tpl">
        {{ d.student ? d.student.name : '-' }}
    </script>
    <script type="text/html" id="pet-type-tpl">
        {{ d.pet_type ? d.pet_type.name : '-' }}
    </script>
    <script type="text/html" id="pet-source-tpl">
        {{ d.pet_source === 'school' ? '学校' : '家庭' }}
    </script>
    <script type="text/html" id="pet-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="活跃|休息" lay-filter="pet-status" {{ d.status == 1 ? 'checked' : '' }} />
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

        form.render('select');

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '宠物名称', field: 'name', align: 'center', minWidth: 120 },
            { title: '所属学生', field: 'student_name', align: 'center', minWidth: 100, templet: '#pet-student-tpl' },
            { title: '宠物类型', field: 'pet_type_name', align: 'center', minWidth: 100, templet: '#pet-type-tpl' },
            { title: '来源', field: 'pet_source', align: 'center', width: 90, templet: '#pet-source-tpl' },
            { title: '等级', field: 'level', align: 'center', width: 70 },
            { title: '经验', field: 'experience', align: 'center', width: 70 },
            { title: '饱食度', field: 'hunger', align: 'center', width: 80 },
            { title: '心情', field: 'happiness', align: 'center', width: 80 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#pet-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#pet-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#pet-table',
            url: '/admin/cmspro/petgarden/api/pets',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#pet-toolbar',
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

        form.on('switch(pet-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/pets/' + id + '/status',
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

        form.on('submit(pet-query)', function(data) {
            table.reload('pet-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(pet-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增宠物',
                    shade: 0.1,
                    area: ['500px', '550px'],
                    content: '<form class="layui-form" lay-filter="pet-add-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">学生ID</label><div class="layui-input-block"><input type="number" name="student_id" lay-verify="required" placeholder="学生ID" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">宠物名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="宠物名称" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">类型ID</label><div class="layui-input-block"><input type="number" name="type_id" lay-verify="required" placeholder="宠物类型ID" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">来源</label><div class="layui-input-block"><select name="pet_source" lay-verify="required"><option value="">请选择来源</option><option value="school">学校</option><option value="family">家庭</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">等级</label><div class="layui-input-block"><input type="number" name="level" value="1" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">经验</label><div class="layui-input-block"><input type="number" name="experience" value="0" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">饱食度</label><div class="layui-input-block"><input type="number" name="hunger" value="100" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">心情</label><div class="layui-input-block"><input type="number" name="happiness" value="100" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">图片</label><div class="layui-input-block"><input type="text" name="image" placeholder="图片地址" class="layui-input"></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="pet-add-submit">提交</button></div>' +
                        '</form>'
                });
                form.render('select');
                form.on('submit(pet-add-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/pets',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('pet-table');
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
                table.reload('pet-table');
            }
        });

        table.on('tool(pet-table)', function(obj) {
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
                                title: '编辑宠物：' + obj.data.name,
                                shade: 0.1,
                                area: ['500px', '550px'],
                                content: '<form class="layui-form" lay-filter="pet-edit-form" style="padding:20px;">' +
                                    '<div class="layui-form-item"><label class="layui-form-label">学生ID</label><div class="layui-input-block"><input type="number" name="student_id" lay-verify="required" value="' + (obj.data.student_id || '') + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">宠物名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" value="' + (obj.data.name || '') + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">类型ID</label><div class="layui-input-block"><input type="number" name="type_id" lay-verify="required" value="' + (obj.data.type_id || '') + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">来源</label><div class="layui-input-block"><select name="pet_source" lay-verify="required"><option value="">请选择来源</option><option value="school"' + (obj.data.pet_source === 'school' ? ' selected' : '') + '>学校</option><option value="family"' + (obj.data.pet_source === 'family' ? ' selected' : '') + '>家庭</option></select></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">等级</label><div class="layui-input-block"><input type="number" name="level" value="' + (obj.data.level || 1) + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">经验</label><div class="layui-input-block"><input type="number" name="experience" value="' + (obj.data.experience || 0) + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">饱食度</label><div class="layui-input-block"><input type="number" name="hunger" value="' + (obj.data.hunger || 100) + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">心情</label><div class="layui-input-block"><input type="number" name="happiness" value="' + (obj.data.happiness || 100) + '" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item"><label class="layui-form-label">图片</label><div class="layui-input-block"><input type="text" name="image" value="' + (obj.data.image || '') + '" placeholder="图片地址" class="layui-input"></div></div>' +
                                    '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="pet-edit-submit">提交</button></div>' +
                                    '</form>'
                            });
                            form.render('select');
                            form.on('submit(pet-edit-submit)', function(data) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/pets/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(data.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('pet-table');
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
                            layer.confirm('确定要删除该宠物？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/pets/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('pet-table');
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
