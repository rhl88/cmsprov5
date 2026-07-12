<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>版块管理</title>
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
                        <input type="text" name="keyword" placeholder="版块名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">启用</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="category-query">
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
            <table id="category-table" lay-filter="category-table"></table>
        </div>
    </div>

    <script type="text/html" id="category-toolbar">
        <div class="layui-btn-container">
            <button class="layui-btn layui-btn-sm" lay-event="add">
                <i class="layui-icon layui-icon-add-1"></i> 新增版块
            </button>
            <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
                <i class="layui-icon layui-icon-delete"></i> 批量删除
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="expandAll">
                <i class="layui-icon layui-icon-spread-left"></i> 展开
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="foldAll">
                <i class="layui-icon layui-icon-shrink-right"></i> 折叠
            </button>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="category-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="category-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>

    <script type="text/html" id="category-sort-tpl">
        <input type="text" name="sort" class="layui-input category-sort-input" value="{{ d.sort || 0 }}" style="width: 50px; text-align: center;" />
        <input type="hidden" name="id" value="{{ d.id }}" />
    </script>
    @endverbatim

    <script type="text/html" id="category-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var dropdown = layui.dropdown;
    var treeTable = layui.treeTable;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 80, fixed: 'left', unresize: true },
        { title: '版块名称', field: 'name', minWidth: 150, align: 'left' },
        { title: 'Slug', field: 'slug', align: 'center', width: 140 },
        { title: '图标', field: 'icon', align: 'center', width: 80 },
        { title: '排序', field: 'sort', align: 'center', width: 80, templet: '#category-sort-tpl' },
        { title: '帖子数', field: 'topic_count', align: 'center', width: 90 },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#category-status-tpl' },
        { title: '操作', toolbar: '#category-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = treeTable.render({
        elem: '#category-table',
        url: '/admin/cmspro/forum/api/categories',
        tree: {
            view: {
                expandAllDefault: false,
                showIcon: false
            },
            data: {
                idKey: 'id',
                parentIdKey: 'parent_id'
            }
        },
        toolbar: '#category-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],
        cellMinWidth: 80,
        maxHeight: ($(window).height() - 200) + 'px',
        cols: cols,
        skin: false,
        parseData: function(res) {
            var catData = res.data;
            if (Array.isArray(catData)) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || res.msg || "",
                    "count": catData.length,
                    "data": catData
                };
            }
            return {
                "code": 1,
                "msg": "数据格式错误",
                "count": 0,
                "data": []
            };
        },
        done: function(res, curr, count) {
            $('.category-sort-input').on('focus', function() { $(this).select(); });
        }
    });

    form.on('submit(category-query)', function(data) {
        inst.reload({ where: data.field });
        return false;
    });

    form.on('switch(category-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/cmspro/forum/api/categories/' + id,
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('状态更新成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(res.msg || '操作失败', { icon: 2, time: 1000 });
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

    treeTable.on('toolbar(category-table)', function(obj) {
        if (obj.event === 'add') {
            window.add();
        } else if (obj.event === 'refresh') {
            treeTable.reload('category-table');
        } else if (obj.event === 'batchRemove') {
            window.batchRemove(obj);
        } else if (obj.event === 'expandAll') {
            treeTable.expandAll('category-table', true);
        } else if (obj.event === 'foldAll') {
            treeTable.expandAll('category-table', false);
        }
    });

    treeTable.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: [
                        { title: '新增子版块', id: 'addChild' },
                        { title: '分类管理', id: 'classification' },
                        { title: '编辑', id: 'edit' },
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'addChild') {
                            window.addChild(obj);
                        } else if (menudata.id === 'classification') {
                            window.openClassification(obj);
                        } else if (menudata.id === 'edit') {
                        window.edit(obj);
                    } else if (menudata.id === 'del') {
                        window.remove(obj);
                    }
                }
            });
        }
    });

    window.add = function() {
        layer.open({
            type: 2,
            title: '新增顶级版块',
            shade: 0.1,
            area: ['600px', '588px'],
            content: '/admin/cmspro/forum/categories/create'
        });
    };

    window.addChild = function(obj) {
        var parentId = 0;
        if (obj && obj.data) {
            parentId = obj.data.id;
        }
        layer.open({
            type: 2,
            title: '新增子版块',
            shade: 0.1,
            area: ['600px', '588px'],
            content: '/admin/cmspro/forum/categories/create?parent_id=' + parentId
        });
    };

    window.edit = function(obj) {
        layer.open({
            type: 2,
            title: '编辑版块：' + obj.data.name,
            shade: 0.1,
            area: ['600px', '588px'],
            content: '/admin/cmspro/forum/categories/' + obj.data.id + '/edit'
        });
    };

    window.remove = function(obj) {
        layer.confirm('确定要删除该版块？该版块下存在子版块或帖子时无法删除，删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/categories/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            obj.del();
                        });
                    } else {
                        layer.msg(res.msg || '删除失败', { icon: 2, time: 1000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                }
            });
        });
    };

    window.batchRemove = function(obj) {
        var checkData = treeTable.checkStatus('category-table').data;
        if (checkData.length === 0) {
            layer.msg('未选中数据', { icon: 3, time: 1000 });
            return false;
        }
        var ids = checkData.map(function(item) { return item.id; });
        layer.confirm('确定要删除选中的 ' + ids.length + ' 个版块？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/categories/batch-delete',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            treeTable.reload('category-table');
                        });
                    } else {
                        layer.msg(res.msg || '删除失败', { icon: 2, time: 1000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                }
            });
        });
    };

    window.openClassification = function(obj) {
        var categoryId = obj ? obj.data.id : 0;
        var categoryName = obj ? obj.data.name : '';
        layer.open({
            type: 2,
            title: '分类管理 - ' + categoryName,
            shade: 0.3,
            area: ['600px', '480px'],
            content: '/admin/cmspro/forum/classifications?category_id=' + categoryId
        });
    };

    window.refresh = function() {
        treeTable.reload('category-table');
    };
});
</script>
</body>
</html>
