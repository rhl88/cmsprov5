<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>分类管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        /* 批量移动弹窗 */
        .category-move-panel { padding: 12px 16px; }
        .category-move-tip { padding: 8px 12px; margin-bottom: 10px; background: #f8f9fa; border: 1px solid #eef0f2; border-radius: 4px; font-size: 13px; color: #666; }
        .category-move-tip strong { color: #333; font-weight: 600; }
        .category-move-disabled { color: #bbb; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <table class="layui-hide" id="category-table" lay-filter="category-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="category-toolbar">
        <div class="layui-btn-container">
            <button class="layui-btn layui-btn-sm" lay-event="add">
                <i class="layui-icon layui-icon-add-1"></i> 添加分类
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="expandAll">
                <i class="layui-icon layui-icon-spread-left"></i> 展开
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="foldAll">
                <i class="layui-icon layui-icon-shrink-right"></i> 折叠
            </button>
            <button class="layui-btn layui-btn-sm layui-btn-warm" lay-event="batchMove">
                <i class="layui-icon layui-icon-transfer"></i> 批量移动
            </button>
            <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDelete">
                <i class="layui-icon layui-icon-delete"></i> 批量删除
            </button>
            <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="saveSort">
                <i class="layui-icon layui-icon-ok"></i> 保存排序
            </button>
        </div>
    </script>

    <script type="text/html" id="category-sort-tpl">
        <input type="number" class="layui-input sort-input" data-id="{{ d.id }}" value="{{ d.sort || 0 }}" min="0" style="width:100%;height:26px;line-height:26px;text-align:center;padding:0 2px;">
    </script>

    <script type="text/html" id="category-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    <script type="text/html" id="category-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="正常|禁用" lay-filter="category-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>

    <script type="text/html" id="category-model-tpl">
        {{# if(d.model){ }}{{ d.model.name }}{{# } else { }}<span style="color:#999">未绑定</span>{{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'dropdown'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;
        var treeTable = layui.treeTable;

        // 批量移动弹窗中当前选中的目标分类 ID，null 表示未选择
        var moveTargetId = null;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            statusCode: {
                401: function() {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                }
            }
        });

        var inst = treeTable.render({
            elem: '#category-table',
            id: 'category-table',
            url: '/api/admin/content-categories',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            cellMinWidth: 80,
            maxHeight: ($(window).height() - 140) + 'px',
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
            cols: [[
                { type: 'checkbox', fixed: 'left' },
                { field: 'id', title: 'ID', width: 80, fixed: 'left', align: 'center', unresize: true },
                { field: 'name', title: '分类名称', minWidth: 150, align: 'left' },
                { field: 'content_model', title: '绑定模型', width: 120, align: 'center', templet: '#category-model-tpl' },
                { field: 'sort', title: '排序', width: 80, align: 'center', templet: '#category-sort-tpl' },
                { field: 'status', title: '状态', width: 100, align: 'center', templet: '#category-status-tpl' },
                { fixed: 'right', title: '操作', width: 100, align: 'center', toolbar: '#category-bar' }
            ]],
            parseData: function(res) {
                var data = res.data;
                if (Array.isArray(data)) {
                    return {
                        "code": res.code === 0 ? 0 : 1,
                        "msg": res.message || "",
                        "count": data.length,
                        "data": data
                    };
                }
                return {
                    "code": 1,
                    "msg": "数据格式错误",
                    "count": 0,
                    "data": []
                };
            }
        });

        treeTable.on('toolbar(category-table)', function(obj) {
            if (obj.event === 'refresh') {
                treeTable.reload('category-table');
            } else if (obj.event === 'add') {
                window.add();
            } else if (obj.event === 'expandAll') {
                treeTable.expandAll('category-table', true);
            } else if (obj.event === 'foldAll') {
                treeTable.expandAll('category-table', false);
            } else if (obj.event === 'saveSort') {
                window.saveSort();
            } else if (obj.event === 'batchMove') {
                window.batchMove();
            } else if (obj.event === 'batchDelete') {
                window.batchDelete();
            }
        });

        treeTable.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                var hasModel = obj.data.model_id ? true : false;
                var menuData = [
                    { title: '编辑', id: 'edit' },
                    { title: '删除', id: 'del' }
                ];
                if (!hasModel) {
                    menuData.splice(1, 0, { title: '添加子分类', id: 'addChild' });
                }
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: menuData,
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            window.edit(obj);
                        } else if (menudata.id === 'del') {
                            window.remove(obj);
                        } else if (menudata.id === 'addChild') {
                            window.addChild(obj);
                        }
                    }
                });
            }
        });

        // 批量移动弹窗：单击分类行选中目标分类
        table.on('row(move-target-table)', function(obj) {
            if (obj.data.disabled) {
                layer.msg('该分类不能作为移动目标', { icon: 5, time: 1500 });
                return;
            }
            moveTargetId = Number(obj.data.id);
            obj.tr.addClass('layui-table-click').siblings().removeClass('layui-table-click');
        });

        form.on('switch(category-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/api/admin/content-categories/' + id + '/status',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('更新成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 2000 });
                        $(obj.elem).prop('checked', !obj.elem.checked);
                        form.render();
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            });
        });

        window.add = function() {
            layer.open({
                type: 2,
                title: '添加分类',
                shade: 0.1,
                maxmin: true,
                area: ['90vw', '600px'],
                content: '/admin/content-category/form'
            });
        };

        window.addChild = function(obj) {
            layer.open({
                type: 2,
                title: '添加子分类',
                shade: 0.1,
                maxmin: true,
                area: ['90vw', '600px'],
                content: '/admin/content-category/form?parent_id=' + obj.data.id
            });
        };

        window.edit = function(obj) {
            layer.open({
                type: 2,
                title: '编辑分类：' + obj.data.name,
                shade: 0.1,
                maxmin: true,
                area: ['90vw', '600px'],
                content: '/admin/content-category/form?id=' + obj.data.id
            });
        };

        window.remove = function(obj) {
            layer.confirm('确定要删除该分类？子分类将一并删除，删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load(2);
                $.ajax({
                    url: '/api/admin/content-categories/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                obj.del();
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            });
        };

        // 获取表格中勾选的分类（treeTable 勾选父级会级联勾选全部子分类）
        function getCheckedCategories() {
            var status = treeTable.checkStatus('category-table');
            return status && status.data ? status.data : [];
        }

        function escapeHtml(str) {
            return String(str === null || str === undefined ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // 批量操作失败：使用弹层展示后端返回的完整提示
        function showBatchError(res) {
            layer.alert(escapeHtml((res && res.message) ? res.message : '操作失败'), {
                icon: 2,
                title: '操作失败'
            });
        }

        // 收集所选分类及其全部子分类 ID
        function collectSubtreeIds(items, ids) {
            var result = [];
            (items || []).forEach(function(item) {
                var id = Number(item.id);
                var childIds = collectSubtreeIds(item.children || [], ids);
                if (ids.indexOf(id) !== -1) {
                    result.push(id);
                }
                result = result.concat(childIds);
            });
            return result.filter(function(id, index) {
                return result.indexOf(id) === index;
            });
        }

        // 构造批量移动的目标分类树：已绑定模型或位于所选子树中的分类不可选
        function buildMoveTargetTree(items, disabledIds) {
            var result = [];
            (items || []).forEach(function(item) {
                var modelId = Number(item.model_id || 0);
                var node = {
                    id: Number(item.id),
                    parent_id: Number(item.parent_id || 0),
                    name: item.name || '',
                    model_name: item.model ? (item.model.name || '') : '',
                    disabled: modelId > 0 || disabledIds.indexOf(Number(item.id)) !== -1
                };
                if (item.children && item.children.length) {
                    node.children = buildMoveTargetTree(item.children, disabledIds);
                }
                result.push(node);
            });
            return result;
        }

        // 批量移动：上级分类移动后，其子分类保持原有上下级关系
        window.batchMove = function() {
            var checked = getCheckedCategories();
            if (!checked.length) {
                layer.msg('请先勾选要移动的分类', { icon: 5, time: 1500 });
                return;
            }
            // 只取顶层选中项：子树随父级整体移动，子孙节点父级保持不变，避免被拍平到目标层级
            var checkedIdMap = {};
            checked.forEach(function(item) {
                checkedIdMap[Number(item.id)] = true;
            });
            var checkedIds = checked.filter(function(item) {
                return !checkedIdMap[Number(item.parent_id)];
            }).map(function(item) {
                return Number(item.id);
            });
            var loading = layer.load(2);
            $.ajax({
                url: '/api/admin/content-categories',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code !== 0 || !Array.isArray(res.data)) {
                        showBatchError(res);
                        return;
                    }
                    openBatchMoveDialog(checkedIds, res.data);
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('分类数据加载失败', { icon: 2, time: 2000 });
                }
            });
        };

        function openBatchMoveDialog(checkedIds, treeData) {
            var subtreeIds = collectSubtreeIds(treeData, checkedIds);
            moveTargetId = null;
            var html = '<div class="category-move-panel">'
                + '<div class="category-move-tip">已选择 <strong>' + checkedIds.length
                + '</strong> 个分类（含子分类共 <strong>' + subtreeIds.length
                + '</strong> 个），移动后子分类保持原有上下级关系。请选择目标分类：</div>'
                + '<table id="move-target-table" lay-filter="move-target-table"></table>'
                + '</div>';
            layer.open({
                type: 1,
                title: '批量移动分类',
                shade: 0.1,
                area: ['620px', '560px'],
                content: html,
                btn: ['确定移动', '取消'],
                success: function() {
                    treeTable.render({
                        elem: '#move-target-table',
                        id: 'move-target-table',
                        data: [{
                            id: 0,
                            parent_id: 0,
                            name: '顶级分类',
                            model_name: '',
                            disabled: false,
                            children: buildMoveTargetTree(treeData, subtreeIds)
                        }],
                        tree: { view: { expandAllDefault: false } },
                        cols: [[
                            {
                                field: 'name', title: '目标分类', minWidth: 240,
                                templet: function(d) {
                                    return d.disabled
                                        ? '<span class="category-move-disabled">' + escapeHtml(d.name) + '</span>'
                                        : escapeHtml(d.name);
                                }
                            },
                            {
                                field: 'model_name', title: '内容模型', width: 150, align: 'center',
                                templet: function(d) {
                                    return d.model_name
                                        ? escapeHtml(d.model_name)
                                        : '<span class="category-move-disabled">未绑定</span>';
                                }
                            }
                        ]],
                        page: false,
                        height: 400,
                        skin: 'line'
                    });
                },
                yes: function(index) {
                    if (moveTargetId === null) {
                        layer.msg('请选择目标分类', { icon: 5, time: 1500 });
                        return;
                    }
                    var loading = layer.load(2);
                    $.ajax({
                        url: '/api/admin/content-categories/batch/move',
                        type: 'PUT',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify({ ids: checkedIds, parent_id: moveTargetId }),
                        success: function(res) {
                            layer.close(loading);
                            if (res.code === 0) {
                                layer.close(index);
                                layer.msg('移动成功', { icon: 1, time: 1000 }, function() {
                                    treeTable.reload('category-table');
                                });
                            } else {
                                showBatchError(res);
                            }
                        },
                        error: function(xhr) {
                            layer.close(loading);
                            showBatchError(xhr.responseJSON || {});
                        }
                    });
                }
            });
        }

        // 批量删除：连同其子分类一并删除
        window.batchDelete = function() {
            var checked = getCheckedCategories();
            if (!checked.length) {
                layer.msg('请先勾选要删除的分类', { icon: 5, time: 1500 });
                return;
            }
            layer.confirm('确定删除选中的 ' + checked.length + ' 个分类？其下子分类将一并删除，删除后无法恢复！', {
                icon: 3,
                title: '批量删除',
                btn: ['确定删除', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load(2);
                $.ajax({
                    url: '/api/admin/content-categories/batch',
                    type: 'DELETE',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        ids: checked.map(function(item) {
                            return Number(item.id);
                        })
                    }),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                treeTable.reload('category-table');
                            });
                        } else {
                            showBatchError(res);
                        }
                    },
                    error: function(xhr) {
                        layer.close(loading);
                        showBatchError(xhr.responseJSON || {});
                    }
                });
            });
        };

        window.saveSort = function() {
            var ids = [];
            var sorts = [];
            var hasInvalid = false;
            $('.layui-table-view .sort-input').each(function() {
                var value = $.trim($(this).val());
                if (!/^\d+$/.test(value)) {
                    hasInvalid = true;
                    return false;
                }
                ids.push(parseInt($(this).data('id'), 10));
                sorts.push(parseInt(value, 10));
            });
            if (hasInvalid) {
                layer.msg('排序值必须为不小于 0 的整数', { icon: 2, time: 2000 });
                return;
            }
            if (!ids.length) {
                layer.msg('暂无可保存的排序数据', { icon: 2, time: 2000 });
                return;
            }
            var loading = layer.load(2);
            $.ajax({
                url: '/api/admin/content-categories/sort',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids, sorts: sorts }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('排序保存成功', { icon: 1, time: 1200 }, function() {
                            treeTable.reload('category-table');
                        });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 2000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                }
            });
        };

        window.refresh = function() {
            treeTable.reload('category-table');
        };
    });
</script>
</body>
</html>
