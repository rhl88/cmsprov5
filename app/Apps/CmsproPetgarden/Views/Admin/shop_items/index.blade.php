<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>商品管理</title>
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
                        <input type="text" name="keyword" placeholder="商品名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="category_id" placeholder="分类ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="source">
                        <option value="">全部来源</option>
                        <option value="school">学校</option>
                        <option value="family">家庭</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="available">上架</option>
                        <option value="unavailable">下架</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="item-query">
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
            <table id="item-table" lay-filter="item-table"></table>
        </div>
    </div>

    <script type="text/html" id="item-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="item-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="item-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="上架|下架" lay-filter="item-status" {{ d.status === 'available' ? 'checked' : '' }} />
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
            { title: '商品名称', field: 'name', align: 'center', minWidth: 140 },
            { title: '分类', field: 'category', align: 'center', templet: function(d) { return d.category ? d.category.name : '-'; } },
            { title: '价格', field: 'price', align: 'center', width: 80 },
            { title: '库存', field: 'stock', align: 'center', width: 80 },
            { title: '来源', field: 'source', align: 'center', width: 90, templet: function(d) { return d.source === 'school' ? '学校' : d.source === 'family' ? '家庭' : '-'; } },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#item-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#item-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#item-table',
            url: '/admin/cmspro/petgarden/api/shop-items',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#item-toolbar',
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

        form.on('switch(item-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/shop-items/' + id + '/status',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 'available' : 'unavailable' }),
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

        form.on('submit(item-query)', function(data) {
            table.reload('item-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        function getItemFormHtml(data) {
            var d = data || {};
            return '<form class="layui-form" lay-filter="item-form" style="padding:20px;">' +
                '<div class="layui-form-item"><label class="layui-form-label">商品名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="商品名称" value="' + (d.name || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">分类ID</label><div class="layui-input-block"><input type="number" name="category_id" placeholder="分类ID" value="' + (d.category_id || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">商品类型</label><div class="layui-input-block"><input type="text" name="type" placeholder="商品类型" value="' + (d.type || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">价格</label><div class="layui-input-block"><input type="number" name="price" lay-verify="required" placeholder="价格（积分）" value="' + (d.price || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">库存</label><div class="layui-input-block"><input type="number" name="stock" placeholder="库存，-1为无限" value="' + (d.stock !== undefined && d.stock !== null ? d.stock : '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">来源</label><div class="layui-input-block"><select name="source" lay-verify="required"><option value="">请选择来源</option><option value="school"' + (d.source === 'school' ? ' selected' : '') + '>学校</option><option value="family"' + (d.source === 'family' ? ' selected' : '') + '>家庭</option></select></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">状态</label><div class="layui-input-block"><select name="status"><option value="available"' + (d.status === 'available' ? ' selected' : '') + '>上架</option><option value="unavailable"' + (d.status === 'unavailable' ? ' selected' : '') + '>下架</option></select></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">宠物用品</label><div class="layui-input-block"><select name="is_pet_supplies"><option value="0"' + (d.is_pet_supplies == 0 ? ' selected' : '') + '>否</option><option value="1"' + (d.is_pet_supplies == 1 ? ' selected' : '') + '>是</option></select></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">心情增加</label><div class="layui-input-block"><input type="number" name="mood_increase" placeholder="心情增加值" value="' + (d.mood_increase || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">饱食度增加</label><div class="layui-input-block"><input type="number" name="hunger_increase" placeholder="饱食度增加值" value="' + (d.hunger_increase || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">商品描述</label><div class="layui-input-block"><textarea name="description" placeholder="商品描述" class="layui-textarea">' + (d.description || '') + '</textarea></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">图片地址</label><div class="layui-input-block"><input type="text" name="image" placeholder="图片地址" value="' + (d.image || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="item-submit">提交</button></div>' +
                '</form>';
        }

        table.on('toolbar(item-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增商品',
                    shade: 0.1,
                    area: ['550px', '600px'],
                    content: getItemFormHtml()
                });
                form.on('submit(item-submit)', function(formData) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/shop-items',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('item-table');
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
                table.reload('item-table');
            }
        });

        table.on('tool(item-table)', function(obj) {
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
                                title: '编辑商品：' + obj.data.name,
                                shade: 0.1,
                                area: ['550px', '600px'],
                                content: getItemFormHtml(obj.data)
                            });
                            form.on('submit(item-submit)', function(formData) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/shop-items/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(formData.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('item-table');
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
                            layer.confirm('确定要删除该商品？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/shop-items/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('item-table');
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
