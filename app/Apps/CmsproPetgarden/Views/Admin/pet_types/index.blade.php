<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>宠物类型管理</title>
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
                        <input type="text" name="keyword" placeholder="类型名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="pet-type-query">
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
            <table id="pet-type-table" lay-filter="pet-type-table"></table>
        </div>
    </div>

    <script type="text/html" id="pet-type-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="pet-type-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="images">状态图片</a>
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="pet-type-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="pet-type-status" {{ d.status == 1 ? 'checked' : '' }} />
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
            { title: '类型名称', field: 'name', align: 'center', minWidth: 120 },
            { title: '默认等级', field: 'default_level', align: 'center', width: 100 },
            { title: '默认经验', field: 'default_experience', align: 'center', width: 100 },
            { title: '默认饱食度', field: 'default_hunger', align: 'center', width: 110 },
            { title: '默认心情', field: 'default_happiness', align: 'center', width: 100 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#pet-type-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#pet-type-bar', align: 'center', width: 180, fixed: 'right' }
        ]];

        table.render({
            elem: '#pet-type-table',
            url: '/admin/cmspro/petgarden/api/pet-types',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#pet-type-toolbar',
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

        form.on('switch(pet-type-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/pet-types/' + id + '/status',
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

        form.on('submit(pet-type-query)', function(data) {
            table.reload('pet-type-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        // 新增/编辑表单HTML
        function getPetTypeFormHtml(data) {
            var isEdit = !!data;
            var d = data || {};
            return '<form class="layui-form" lay-filter="pet-type-form" style="padding:20px;">' +
                '<div class="layui-form-item"><label class="layui-form-label">类型名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="请输入类型名称" value="' + (d.name || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">默认图片</label><div class="layui-input-block"><input type="text" name="default_image" placeholder="默认图片URL" value="' + (d.default_image || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">默认等级</label><div class="layui-input-block"><input type="number" name="default_level" value="' + (d.default_level || 1) + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">默认经验</label><div class="layui-input-block"><input type="number" name="default_experience" value="' + (d.default_experience || 0) + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">默认饱食度</label><div class="layui-input-block"><input type="number" name="default_hunger" value="' + (d.default_hunger || 80) + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">默认心情</label><div class="layui-input-block"><input type="number" name="default_happiness" value="' + (d.default_happiness || 80) + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="pet-type-submit">提交</button></div>' +
                '</form>';
        }

        table.on('toolbar(pet-type-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增宠物类型',
                    shade: 0.1,
                    area: ['500px', '520px'],
                    content: getPetTypeFormHtml()
                });
                form.on('submit(pet-type-submit)', function(formData) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/pet-types',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('pet-type-table');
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
                table.reload('pet-type-table');
            }
        });

        table.on('tool(pet-type-table)', function(obj) {
            if (obj.event === 'images') {
                // 状态图片管理弹窗
                var petTypeId = obj.data.id;
                var images = obj.data.status_images || [];
                openStatusImageModal(petTypeId, images);
            } else if (obj.event === 'more') {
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
                                title: '编辑宠物类型：' + obj.data.name,
                                shade: 0.1,
                                area: ['500px', '520px'],
                                content: getPetTypeFormHtml(obj.data)
                            });
                            form.on('submit(pet-type-submit)', function(formData) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/pet-types/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(formData.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('pet-type-table');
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
                            layer.confirm('确定要删除该宠物类型？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/pet-types/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('pet-type-table');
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

        // 状态图片管理弹窗
        function openStatusImageModal(petTypeId, images) {
            var html = '<div style="padding:15px;">' +
                '<table class="layui-table" lay-size="sm" id="status-img-table-' + petTypeId + '">' +
                '<thead><tr><th>状态</th><th>等级</th><th>图片URL</th><th>操作</th></tr></thead><tbody>';

            if (images.length === 0) {
                html += '<tr class="no-data-row"><td colspan="4" style="text-align:center;color:#999;">暂无状态图片</td></tr>';
            } else {
                for (var i = 0; i < images.length; i++) {
                    html += '<tr data-id="' + images[i].id + '">' +
                        '<td><input type="text" class="layui-input layui-input-sm" name="img_status" value="' + images[i].status + '"></td>' +
                        '<td><input type="number" class="layui-input layui-input-sm" name="img_level" value="' + images[i].level + '"></td>' +
                        '<td><input type="text" class="layui-input layui-input-sm" name="img_url" value="' + images[i].image_url + '"></td>' +
                        '<td><button type="button" class="layui-btn layui-btn-xs layui-btn-danger img-remove-btn">删除</button></td>' +
                        '</tr>';
                }
            }

            html += '</tbody></table>' +
                '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="add-img-btn-' + petTypeId + '"><i class="layui-icon layui-icon-add-1"></i> 添加状态图片</button>' +
                '<button type="button" class="layui-btn layui-btn-sm" id="save-img-btn-' + petTypeId + '" style="margin-left:10px;">保存</button>' +
                '</div>';

            layer.open({
                type: 1,
                title: '状态图片管理',
                shade: 0.1,
                area: ['700px', '500px'],
                content: html,
                success: function(layero) {
                    // 添加行
                    layero.find('#add-img-btn-' + petTypeId).on('click', function() {
                        var newRow = '<tr data-id="">' +
                            '<td><input type="text" class="layui-input layui-input-sm" name="img_status" placeholder="如：happy"></td>' +
                            '<td><input type="number" class="layui-input layui-input-sm" name="img_level" value="1"></td>' +
                            '<td><input type="text" class="layui-input layui-input-sm" name="img_url" placeholder="图片URL"></td>' +
                            '<td><button type="button" class="layui-btn layui-btn-xs layui-btn-danger img-remove-btn">删除</button></td>' +
                            '</tr>';
                        layero.find('.no-data-row').remove();
                        layero.find('tbody').append(newRow);
                    });

                    // 删除行
                    layero.on('click', '.img-remove-btn', function() {
                        $(this).closest('tr').remove();
                    });

                    // 保存
                    layero.find('#save-img-btn-' + petTypeId).on('click', function() {
                        var statusImages = [];
                        layero.find('tbody tr').each(function() {
                            var row = $(this);
                            var s = row.find('input[name=img_status]').val();
                            var l = row.find('input[name=img_level]').val();
                            var u = row.find('input[name=img_url]').val();
                            var id = row.data('id');
                            if (s && u) {
                                var img = { status: s, level: parseInt(l) || 1, image_url: u };
                                if (id) img.id = id;
                                statusImages.push(img);
                            }
                        });

                        $.ajax({
                            url: '/admin/cmspro/petgarden/api/pet-types/' + petTypeId,
                            type: 'PUT',
                            dataType: 'json',
                            contentType: 'application/json',
                            data: JSON.stringify({ name: 'update_images', status_images: statusImages }),
                            success: function(res) {
                                if (res.code === 0) {
                                    layer.msg('保存成功', { icon: 1, time: 1000 }, function() {
                                        layer.closeAll();
                                        table.reload('pet-type-table');
                                    });
                                } else {
                                    layer.msg(res.message || '保存失败', { icon: 2, time: 1000 });
                                }
                            },
                            error: function() {
                                layer.msg('请求失败', { icon: 2, time: 1000 });
                            }
                        });
                    });
                }
            });
        }
    });
</script>
</body>
</html>
