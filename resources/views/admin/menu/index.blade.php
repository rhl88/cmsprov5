<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>菜单管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        /* 移动弹窗目标父级树形下拉（与菜单表单页上级菜单选择器样式一致） */
        .parent-tree-wrap { position: relative; }
        .parent-tree-input { cursor: pointer; background: #fff; }
        .parent-tree-panel {
            position: absolute; top: 100%; left: 0; right: 0; z-index: 9999;
            background: #fff; border: 1px solid #e2e2e2; border-radius: 2px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .15); max-height: 300px; overflow-y: auto;
        }
        .parent-tree-search {
            padding: 6px 8px; border-bottom: 1px solid #f0f0f0;
            position: sticky; top: 0; background: #fff; z-index: 1;
        }
        .parent-tree-search .layui-input { width: 100%; height: 28px; font-size: 12px; }
        .parent-tree-list { margin: 4px 0; padding: 0 4px 4px; }
        .parent-tree-children { margin: 0; padding: 0; }
        .parent-tree-row {
            display: flex; align-items: center; line-height: 26px;
            padding: 0 6px; cursor: pointer; border-radius: 2px; white-space: nowrap;
        }
        .parent-tree-row:hover { background: #f5f5f5; }
        .parent-tree-row.active { background: #f0f9eb; color: #36b368; }
        .parent-tree-toggle {
            width: 16px; height: 26px; line-height: 26px; text-align: center;
            flex: 0 0 auto; color: #999; font-size: 12px; margin-right: 2px;
        }
        .parent-tree-toggle.layui-icon:hover { color: #36b368; }
        /* 无子级节点：占位保持名称与 +/- 图标列对齐，但完全不可见 */
        .parent-tree-blank { visibility: hidden; }
        .parent-tree-label { flex: 1; overflow: hidden; text-overflow: ellipsis; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-tab layui-tab-card" lay-filter="MenuType">
            <ul class="layui-tab-title" id="terminal-tabs"></ul>
        </div>
        <div class="layui-card-body">
            <table class="layui-hide" id="menu-table" lay-filter="menu-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="menu-toolbar">
        <div class="layui-btn-container">
            <button class="layui-btn layui-btn-sm" lay-event="add" data-permission="admin.menu.store">
                <i class="layui-icon layui-icon-add-1"></i> 新增
            </button>
            <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="move" data-permission="admin.menu.update">
                <i class="layui-icon layui-icon-transfer"></i> 移动
            </button>
            <button class="layui-btn layui-btn-sm layui-btn-warm" lay-event="setSort">
                <i class="layui-icon layui-icon-ok-circle"></i> 保存排序
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="expandAll">
                <i class="layui-icon layui-icon-spread-left"></i> 展开
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="foldAll">
                <i class="layui-icon layui-icon-shrink-right"></i> 折叠
            </button>
            <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="terminal">
                <i class="layui-icon layui-icon-app"></i> 终端管理
            </button>
            <button class="layui-btn layui-btn-sm" lay-event="refreshMenu" style="float:right;margin-right: 40px;">
                <i class="layui-icon layui-icon-refresh-3"></i> 刷新菜单
            </button>
        </div>
    </script>

    <script type="text/html" id="menu-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    <script type="text/html" id="menu-type-tpl">
        {{# var t = parseInt(d.type); if(t === 1){ }}
            <span class="layui-badge layui-bg-blue">目录</span>
        {{# } else if(t === 2){ }}
            <span class="layui-badge layui-bg-green">菜单</span>
        {{# } else if(t === 3){ }}
            <span class="layui-badge layui-bg-orange">按钮</span>
        {{# } else { }}
            <span class="layui-badge layui-bg-gray">{{ d.type || '-' }}</span>
        {{# } }}
    </script>

    <script type="text/html" id="menu-icon-tpl">
        {{# var ico = d.icon || ''; }}
        {{# var iconMap = { IconSetting: 'layui-icon layui-icon-set', IconMenu: 'layui-icon layui-icon-menu-fill', IconImage: 'layui-icon layui-icon-picture', IconFile: 'layui-icon layui-icon-file' }; }}
        {{# if(ico.startsWith('Icon') && iconMap[ico]){ ico = iconMap[ico]; } }}
        {{# if(ico && ico.indexOf('/') !== 0){ }}
            <i class="{{ ico }}" style="font-size: 16px;"></i>
        {{# } else { }}
            <span style="color: #ccc;">-</span>
        {{# } }}
    </script>

    <script type="text/html" id="menu-visible-tpl">
        <input type="checkbox" name="visible" value="{{ d.id }}" lay-skin="switch" lay-text="显示|隐藏" lay-filter="menu-visible" {{ d.visible == 1 ? 'checked' : '' }} />
    </script>

    <script type="text/html" id="menu-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="正常|禁用" lay-filter="menu-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>

    <script type="text/html" id="menu-sort-tpl">
        <input type="text" name="sort" class="layui-input menu-sort-input" value="{{ d.sort || 0 }}" style="width: 50px; text-align: center;" />
        <input type="hidden" name="id" value="{{ d.id }}" />
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'dropdown', 'element'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;
        var element = layui.element;
        var treeTable = layui.treeTable;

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

        // 根据权限隐藏工具栏按钮
        $('#menu-toolbar [data-permission]').each(function() {
            if (!window.hasPermission || !window.hasPermission($(this).data('permission'))) {
                $(this).hide();
            }
        });

        /**
         * 判断当前页面是否在 WebOS 桌面内打开
         *
         * WebOS 桌面页（/admin/cmspro/webos）在自身 window 上注入 CMSPRO_WEBOS 运行时：
         * - 应用页以桌面页的子 iframe 加载（open_type=_iframe）→ top.CMSPRO_WEBOS 可达；
         * - 路由模式片段（open_type=_component）直接注入桌面文档 → 自身 window 上即有该运行时。
         * 传统后台（PearAdmin）没有该运行时，且不存在时也无副作用。
         * 跨域访问 top/parent 的属性会抛异常，统一 try 兜底。
         */
        function isInWebosDesktop() {
            try {
                if (window.CMSPRO_WEBOS) return true;
                if (window.top !== window && window.top.CMSPRO_WEBOS) return true;
                if (window.parent && window.parent !== window && window.parent.CMSPRO_WEBOS) return true;
            } catch (e) {
                // 跨域访问抛异常：视为不在 WebOS 内
            }
            return false;
        }

        /**
         * WebOS 桌面内隐藏“刷新菜单”
         *
         * 该按钮调用的是 top.PearAdmin.refreshMenu() 刷新传统后台侧边栏，
         * WebOS 没有 PearAdmin 侧栏，点击只会弹出“未找到 PearAdmin 实例”，因此在桌面内隐藏。
         */
        function applyWebosToolbarState() {
            if (!isInWebosDesktop()) return;
            $('#menu-table').next('.layui-table-view')
                .find('.layui-table-tool [lay-event="refreshMenu"]')
                .hide();
        }

        var currentTerminal = '';
        var inst;

        function loadTerminals() {
            $.ajax({
                url: '/api/admin/menus/terminals?per_page=100',
                type: 'GET',
                dataType: 'json',
                async: false,
                success: function(res) {
                    if (res.code === 0 && res.data && res.data.items && res.data.items.length > 0) {
                        var html = '';
                        $.each(res.data.items, function(i, item) {
                            if (i === 0) {
                                currentTerminal = item.type;
                                html += '<li lay-id="' + item.type + '" class="layui-this">' + item.name + '</li>';
                            } else {
                                html += '<li lay-id="' + item.type + '">' + item.name + '</li>';
                            }
                        });
                        $('#terminal-tabs').html(html);
                        element.render('tab');
                    } else {
                        $('#terminal-tabs').html('<li lay-id="" class="layui-this">默认</li>');
                    }
                },
                error: function() {
                    $('#terminal-tabs').html('<li lay-id="" class="layui-this">默认</li>');
                }
            });
        }

        loadTerminals();

        element.on('tab(MenuType)', function(data) {
            currentTerminal = this.getAttribute('lay-id');
            if (inst) {
                var url = '/api/admin/menus';
                if (currentTerminal && currentTerminal !== '') {
                    url += '?terminal=' + currentTerminal;
                }
                inst.reload({ url: url });
            }
        });

        inst = treeTable.render({
            elem: '#menu-table',
            url: '/api/admin/menus' + (currentTerminal ? '?terminal=' + currentTerminal : ''),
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
                    // children：仅向下级联（勾父→子孙全选），勾子不再向上把父级自动勾成全选，
                    // 父级半选视觉由 syncHalfCheckVisual 自行维护
                    cascade: 'children',
                    idKey: 'id',
                    parentIdKey: 'parent_id'
                }
            },
            toolbar: '#menu-toolbar',
            cols: [[
                { type: 'checkbox', fixed: 'left' },
                { field: 'id', title: 'ID', width: 80, fixed: 'left', align: 'center', unresize: true },
                { field: 'name', title: '菜单名称', minWidth: 150, align: 'left' },
                { field: 'type', title: '类型', width: 80, align: 'center', templet: '#menu-type-tpl' },
                { field: 'icon', title: '图标', width: 80, align: 'center', templet: '#menu-icon-tpl' },
                { field: 'path', title: '路径', minWidth: 140, align: 'left' },
                { field: 'sort', title: '排序', width: 80, align: 'center', templet: '#menu-sort-tpl' },
                { field: 'visible', title: '可见', width: 100, align: 'center', templet: '#menu-visible-tpl' },
                { field: 'status', title: '状态', width: 100, align: 'center', templet: '#menu-status-tpl' },
                { fixed: 'right', title: '操作', width: 100, align: 'center', toolbar: '#menu-bar' }
            ]],
            parseData: function(res) {
                var menuData = res.data;
                if (Array.isArray(menuData)) {
                    return {
                        "code": res.code === 0 ? 0 : 1,
                        "msg": res.message || "",
                        "count": menuData.length,
                        "data": menuData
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
                // 工具栏每次重载后重新应用 WebOS 内的按钮可见性
                applyWebosToolbarState();
                $('.menu-sort-input').on('focus', function() { $(this).select(); });
                syncHalfCheckVisual();
            }
        });

        // 同步父级复选框半选视觉：子孙存在勾选且自身未勾选的行显示半选状态。
        // cascade 为 children 时 layui 不再向上联动，父级半选需自行维护；
        // 行的 lay-data-index 为树形层级索引（如 0-1-2），前缀即祖先行索引。
        function syncHalfCheckVisual() {
            var $rows = $('#menu-table').next('.layui-table-view').find('tr[lay-data-index]');
            // 先清空所有行内复选框的半选状态，再按当前勾选集合重算，保证幂等
            $rows.find('input[name="layTableCheckbox"]').prop('indeterminate', false);
            $rows.find('input[name="layTableCheckbox"]:checked').each(function() {
                var parts = $(this).closest('tr').attr('lay-data-index').split('-');
                for (var i = parts.length - 1; i > 0; i--) {
                    var parentCb = $rows.filter('[lay-data-index="' + parts.slice(0, i).join('-') + '"]')
                        .find('input[name="layTableCheckbox"]').first();
                    if (parentCb.length && !parentCb.prop('checked')) {
                        parentCb.prop('indeterminate', true);
                    }
                }
            });
        }

        // 勾选/取消勾选后同步父级半选视觉
        treeTable.on('checkbox(menu-table)', function() {
            syncHalfCheckVisual();
        });

        treeTable.on('toolbar(menu-table)', function(obj) {
            if (obj.event === 'refresh') {
                treeTable.reload('menu-table');
            } else if (obj.event === 'add') {
                window.add();
            } else if (obj.event === 'move') {
                window.batchMove();
            } else if (obj.event === 'setSort') {
                window.saveSort();
            } else if (obj.event === 'expandAll') {
                treeTable.expandAll('menu-table', true);
            } else if (obj.event === 'foldAll') {
                treeTable.expandAll('menu-table', false);
            } else if (obj.event === 'terminal') {
                window.openTerminal();
            } else if (obj.event === 'refreshMenu') {
                window.refreshMenu();
            }
        });

        treeTable.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                var menuData = [
                    { title: '新增子菜单', id: 'add', permission: 'admin.menu.store' },
                    { title: '编辑', id: 'edit', permission: 'admin.menu.update' },
                    { title: '删除', id: 'del', permission: 'admin.menu.destroy' }
                ];
                // 根据权限过滤菜单项
                if (window.hasPermission) {
                    menuData = menuData.filter(function(item) {
                        return window.hasPermission(item.permission);
                    });
                }
                if (menuData.length === 0) return;
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: menuData,
                    click: function(menudata) {
                        if (menudata.id === 'add') {
                            window.add(obj);
                        } else if (menudata.id === 'edit') {
                            window.edit(obj);
                        } else if (menudata.id === 'del') {
                            window.remove(obj);
                        }
                    }
                });
            }
        });

        form.on('switch(menu-visible)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/api/admin/menus/' + id + '/visible',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ visible: obj.elem.checked ? 1 : 0 }),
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

        form.on('switch(menu-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/api/admin/menus/' + id + '/status',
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

        window.add = function(obj) {
            var parentId = 0;
            if (obj && obj.data) {
                parentId = obj.data.id;
            }
            layer.open({
                type: 2,
                title: '新增菜单',
                shade: 0.1,
                area: ['750px', '590px'],
                content: '/admin/menu/form?parent_id=' + parentId + '&terminal=' + currentTerminal
            });
        };

        window.edit = function(obj) {
            layer.open({
                type: 2,
                title: '编辑菜单：' + obj.data.name,
                shade: 0.1,
                area: ['750px', '590px'],
                content: '/admin/menu/form?id=' + obj.data.id + '&terminal=' + currentTerminal
            });
        };

        window.remove = function(obj) {
            layer.confirm('确定要删除该菜单？子菜单将一并删除，删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load(2);
                $.ajax({
                    url: '/api/admin/menus/' + obj.data.id,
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

        window.saveSort = function() {
            var load = layer.load(2);
            var ids = [];
            var sorts = [];
            $('.menu-sort-input').each(function() {
                var input = $(this);
                var hiddenId = input.siblings('input[name="id"]');
                if (hiddenId.val()) {
                    ids.push(hiddenId.val());
                    sorts.push(input.val() || 0);
                }
            });

            if (ids.length === 0) {
                layer.close(load);
                layer.msg('没有可保存的数据', { icon: 2, time: 1500 });
                return;
            }

            $.ajax({
                url: '/api/admin/menus/sort',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids, sorts: sorts }),
                success: function(res) {
                    layer.close(load);
                    if (res.code === 0) {
                        layer.msg('排序保存成功', { icon: 1, time: 1000 }, function() {
                            treeTable.reload('menu-table');
                        });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 2000 });
                    }
                },
                error: function() {
                    layer.close(load);
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                }
            });
        };

        window.openTerminal = function() {
            layer.open({
                type: 2,
                title: '终端管理',
                shade: 0.1,
                area: ['800px', '600px'],
                content: '/admin/menu/terminal'
            });
        };

        window.batchMove = function() {
            var checkData = treeTable.checkStatus('menu-table').data;
            if (checkData.length === 0) {
                layer.msg('请先选择要移动的菜单', { icon: 3, time: 1500 });
                return;
            }

            // 勾选父节点时子孙会被级联勾选，这里只保留顶层选中项（父级不在勾选集合内），
            // 子树随父节点整体移动，避免子孙被拍平到目标层级
            var idSet = {};
            checkData.forEach(function(item) { idSet[item.id] = true; });
            var ids = checkData.filter(function(item) { return !idSet[item.parent_id]; })
                .map(function(item) { return item.id; });
            // 完整勾选集合（含级联子孙），用于目标父级下拉排除，防止移动到自身子树下形成环
            var allCheckedIds = checkData.map(function(item) { return item.id; });

            // 获取当前终端的所有菜单树，构建目标父级树形下拉
            var url = '/api/admin/menus/tree';
            if (currentTerminal && currentTerminal !== '') {
                url += '?terminal_type=' + encodeURIComponent(currentTerminal);
            }
            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code !== 0 || !res.data) {
                        layer.msg('加载菜单树失败', { icon: 2, time: 1500 });
                        return;
                    }
                    // 目标父级树：剔除按钮与勾选节点（含子树），与表单页上级菜单一致
                    var moveTreeData = filterMenuTree(res.data, allCheckedIds);

                    layer.open({
                        type: 1,
                        title: '批量移动菜单（已选' + ids.length + '个）',
                        shade: [0.5, '#000'],
                        shadeClose: 0,
                        closeBtn: 1,
                        area: ['460px', '420px'],
                        content: '<form class="layui-form" style="padding:20px;" lay-filter="moveMenuForm">'
                            + '<div class="layui-form-item">'
                            + '<label class="layui-form-label" style="width:80px;">目标父级</label>'
                            + '<div class="layui-input-block parent-tree-wrap" style="margin-left:110px;">'
                            + '<input type="hidden" id="move_parent_id" value="0">'
                            + '<input type="text" id="move_parent_name" value="顶级菜单" placeholder="请选择目标父级" autocomplete="off" readonly class="layui-input parent-tree-input">'
                            + '<div id="move_tree_panel" class="parent-tree-panel" style="display:none;">'
                            + '<div class="parent-tree-search">'
                            + '<input type="text" id="move_tree_keyword" placeholder="输入名称过滤，自动展开命中项" autocomplete="off" class="layui-input">'
                            + '</div>'
                            + '<ul id="move_tree_list" class="parent-tree-list"></ul>'
                            + '</div></div></div>'
                            + '<div class="layui-form-item" style="text-align:center;margin-top:30px;">'
                            + '<button class="layui-btn layui-btn-normal" id="moveConfirmBtn">确定移动</button>'
                            + '<button class="layui-btn layui-btn-primary" id="moveCancelBtn">取消</button>'
                            + '</div></form>',
                        success: function(layero) {
                            // 顶部固定「顶级菜单」行 + 排除勾选节点后的当前终端菜单树
                            var $list = $('#move_tree_list');
                            $list.append(
                                '<li class="parent-tree-item">' +
                                '<div class="parent-tree-row" data-id="0" style="padding-left:4px;">' +
                                '<i class="parent-tree-toggle parent-tree-blank"></i>' +
                                '<span class="parent-tree-label" title="顶级菜单">顶级菜单</span>' +
                                '</div></li>'
                            );
                            buildMoveTreeNodes($list, moveTreeData, 0);
                            bindMoveTreeDocClose();
                            applyMoveParentSelection('0');

                            // +/- 切换展开收起
                            $('#move_tree_list').on('click', '.parent-tree-toggle', function(e) {
                                e.stopPropagation();
                                var $li = $(this).closest('.parent-tree-item');
                                var $children = $li.children('.parent-tree-children');
                                if ($children.is(':visible')) {
                                    $children.hide();
                                    setMoveToggleIcon($li.children('.parent-tree-row'), false);
                                } else {
                                    $children.show();
                                    setMoveToggleIcon($li.children('.parent-tree-row'), true);
                                }
                            });
                            // 点击名称选中
                            $('#move_tree_list').on('click', '.parent-tree-row', function(e) {
                                e.stopPropagation();
                                applyMoveParentSelection($(this).data('id'));
                                $('#move_tree_panel').hide();
                            });
                            // 关键字过滤
                            $('#move_tree_keyword').on('input', filterMoveTree);
                            // 点击输入框开合面板
                            $('#move_parent_name').on('click', function() {
                                $('#move_tree_panel').toggle();
                                if ($('#move_tree_panel').is(':visible')) {
                                    filterMoveTree();
                                }
                            });

                            layero.find('#moveConfirmBtn').on('click', function() {
                                var parentId = $('#move_parent_id').val() || '0';
                                var load = layer.load(2);
                                $.ajax({
                                    url: '/api/admin/menus/move',
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify({ ids: ids, parent_id: parseInt(parentId) }),
                                    success: function(res) {
                                        layer.close(load);
                                        if (res.code === 0) {
                                            layer.msg('移动成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                treeTable.reload('menu-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '移动失败', { icon: 2, time: 2000 });
                                        }
                                    },
                                    error: function() {
                                        layer.close(load);
                                        layer.msg('请求失败', { icon: 2, time: 2000 });
                                    }
                                });
                            });
                            layero.find('#moveCancelBtn').on('click', function() {
                                layer.closeAll();
                            });
                        }
                    });
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                }
            });
        };

        // ===== 移动弹窗目标父级树形下拉（与菜单表单页上级菜单选择器一致） =====

        function escapeHtmlAttr(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/"/g, '&quot;')
                .replace(/</g, '&lt;').replace(/>/g, '&gt;');
        }

        // 剔除按钮与勾选节点（含其子树），返回可作为移动目标的树
        function filterMenuTree(items, excludeIds) {
            var result = [];
            (items || []).forEach(function(item) {
                if (item.type == 3) return; // 按钮不能作为父级，与表单页一致
                if (excludeIds.indexOf(item.id) !== -1) return; // 防止移动到自身子树下形成环
                var node = $.extend({}, item);
                node.children = filterMenuTree(item.children, excludeIds);
                result.push(node);
            });
            return result;
        }

        // 递归渲染树节点：子级默认收起，有子级的节点显示 +/- 切换图标
        function buildMoveTreeNodes($ul, items, level) {
            if (!items || !items.length) return;
            items.forEach(function(item) {
                var hasChildren = item.children && item.children.length;
                var li = '<li class="parent-tree-item">' +
                    '<div class="parent-tree-row" data-id="' + item.id + '" style="padding-left:' + (level * 14 + 4) + 'px;">' +
                    (hasChildren
                        ? '<i class="layui-icon layui-icon-addition parent-tree-toggle" title="展开/收起"></i>'
                        : '<i class="parent-tree-toggle parent-tree-blank"></i>') +
                    '<span class="parent-tree-label" title="' + escapeHtmlAttr(item.name) + '">' +
                    escapeHtmlAttr(item.name) + '</span>' +
                    '</div>';
                if (hasChildren) {
                    li += '<ul class="parent-tree-children" style="display:none;"></ul>';
                }
                li += '</li>';
                var $li = $(li);
                $ul.append($li);
                if (hasChildren) {
                    buildMoveTreeNodes($li.children('.parent-tree-children'), item.children, level + 1);
                }
            });
        }

        function setMoveToggleIcon($row, expanded) {
            var $t = $row.children('.parent-tree-toggle');
            if ($t.hasClass('layui-icon')) {
                $t.toggleClass('layui-icon-addition', !expanded).toggleClass('layui-icon-subtraction', expanded);
            }
        }

        // 展开选中项的祖先链并切换对应 +/- 图标
        function expandMoveAncestors($row) {
            $row.parents('li.parent-tree-item').each(function() {
                $(this).children('.parent-tree-children').show();
                setMoveToggleIcon($(this).children('.parent-tree-row'), true);
            });
        }

        // 关键字过滤：命中节点及其祖先显示并自动展开；无关键字恢复默认收起并展开选中路径
        function filterMoveTreeNode($li, keyword) {
            var $row = $li.children('.parent-tree-row');
            var selfHit = $row.find('.parent-tree-label').text().toLowerCase().indexOf(keyword) !== -1;
            var $children = $li.children('.parent-tree-children');
            var childHit = false;
            if ($children.length) {
                $children.children('.parent-tree-item').each(function() {
                    if (filterMoveTreeNode($(this), keyword)) childHit = true;
                });
            }
            var visible = selfHit || childHit;
            $li.toggle(visible);
            if ($children.length) {
                $children.toggle(childHit);
                setMoveToggleIcon($row, childHit);
            }
            return visible;
        }

        function filterMoveTree() {
            var keyword = $.trim($('#move_tree_keyword').val()).toLowerCase();
            if (!keyword) {
                $('#move_tree_list .parent-tree-item').show();
                $('#move_tree_list .parent-tree-children').hide();
                $('#move_tree_list .parent-tree-row .parent-tree-toggle')
                    .removeClass('layui-icon-subtraction').addClass('layui-icon-addition');
                expandMoveAncestors($('#move_tree_list .parent-tree-row.active').first());
                return;
            }
            $('#move_tree_list > .parent-tree-item').each(function() {
                filterMoveTreeNode($(this), keyword);
            });
        }

        // 选中目标父级：回填隐藏域与展示名称，面板内高亮
        function applyMoveParentSelection(id) {
            id = String(id == null || id === '' ? '0' : id);
            var $rows = $('#move_tree_panel .parent-tree-row');
            var $target = $rows.filter('[data-id="' + id + '"]').first();
            $rows.removeClass('active');
            if ($target.length) {
                $target.addClass('active');
                $('#move_parent_id').val(id);
                $('#move_parent_name').val($target.find('.parent-tree-label').text());
            } else {
                $('#move_parent_id').val('0');
                $('#move_parent_name').val('顶级菜单');
            }
            if ($('#move_tree_panel').is(':visible')) {
                filterMoveTree();
            }
        }

        // 点击弹窗外关闭下拉面板（document 只绑定一次，作用于当前打开的弹窗）
        var moveTreeDocCloseBound = false;
        function bindMoveTreeDocClose() {
            if (moveTreeDocCloseBound) return;
            moveTreeDocCloseBound = true;
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.parent-tree-wrap').length) {
                    $('#move_tree_panel').hide();
                }
            });
        }

        window.refresh = function() {
            treeTable.reload('menu-table');
        };

        /**
         * 刷新菜单：无刷新更新侧边栏菜单
         *
         * 与应用中心启用/禁用应用后的刷新菜单行为保持一致，
         * 调用父框架 PearAdmin 的 refreshMenu 方法。
         */
        window.refreshMenu = function() {
            if (top.PearAdmin && top.PearAdmin.refreshMenu) {
                top.PearAdmin.refreshMenu();
            } else {
                layer.msg('刷新菜单失败：未找到 PearAdmin 实例', { icon: 2, time: 2000 });
            }
        };
    });
</script>
</body>
</html>
