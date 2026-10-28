<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>菜单表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 95%; }
    .layui-form-select .layui-edge {right: 20px;}

    /* 上级菜单树形下拉面板 */
    .parent-tree-wrap { position: relative; }
    .parent-tree-input { cursor: pointer; background: #fff; }
    .parent-tree-panel {
        position: absolute; top: 100%; left: 0; right: 12px; z-index: 9999;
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

<body>
    <form class="layui-form" action=""  style="padding: 10px;">
        <input type="hidden" id="id" name="id" value="">
        <div class="layui-form-item">
            <label class="layui-form-label">上级菜单</label>
            <div class="layui-input-block parent-tree-wrap">
                <input type="hidden" id="parent_id" name="parent_id" value="0">
                <input type="text" id="parent_name" value="顶级菜单" placeholder="请选择上级菜单" autocomplete="off"
                       readonly class="layui-input parent-tree-input">
                <div id="parent_tree_panel" class="parent-tree-panel" style="display:none;">
                    <div class="parent-tree-search">
                        <input type="text" id="parent_tree_keyword" placeholder="输入名称过滤，自动展开命中项"
                               autocomplete="off" class="layui-input">
                    </div>
                    <ul id="parent_tree_list" class="parent-tree-list"></ul>
                </div>
            </div>
        </div>
        <div class="layui-form-item" style="display: none;">
            <label class="layui-form-label">所属终端</label>
            <div class="layui-input-block">
                <select id="terminal_type" name="terminal_type" lay-search="">
                    <option value="">请选择终端</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">菜单名称</label>
            <div class="layui-input-block">
                <input type="text" id="name" name="name" lay-verify="required" lay-reqText="菜单名称不能为空" placeholder="请输入菜单名称" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">图标</label>
            <div class="layui-input-block">
                <input type="text" id="icon" name="icon" placeholder="选择图标" autocomplete="off" class="layui-input icon-selected1" />
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">路径</label>
            <div class="layui-input-block">
                <input type="text" id="path" name="path" placeholder="请输入路由路径，如 /admin/user" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item" style="display: none;">
            <label class="layui-form-label">组件</label>
            <div class="layui-input-block">
                <input type="text" id="component" name="component" placeholder="请输入组件路径（可选）" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item" style="display: none;">
            <label class="layui-form-label">权限编码</label>
            <div class="layui-input-block">
                <input type="text" id="permission_code" name="permission_code" placeholder="请输入权限编码（可选）" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">打开方式</label>
            <div class="layui-input-block" style="width: 300px; ">
                <select id="open_type" name="open_type" lay-filter="open_type">
                    <option value="_iframe" selected>嵌套网页</option>
                    <option value="_component">路由模式</option>
                    <option value="_blank">新建窗口</option>
                    <option value="_layer">弹窗网页</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">类型</label>
            <div class="layui-input-block" style="width: 300px; ">
                <select id="type" name="type">
                    <option value="1">目录</option>
                    <option value="2">菜单</option>
                    <option value="3">按钮</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">是否可见</label>
            <div class="layui-input-block">
                <input type="checkbox" id="visible" name="visible" lay-skin="switch" lay-text="显示|隐藏" checked>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">排序</label>
            <div class="layui-input-block">
                <input type="number" id="sort" name="sort" value="0" placeholder="请输入排序，数字越小越靠前" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">状态</label>
            <div class="layui-input-block">
                <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="正常|禁用" checked>
            </div>
        </div>
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
        layui.use(['form', 'jquery', 'iconSelectedPlus'], function() {
            var form = layui.form;
            var $ = layui.jquery;
            var iconSelectedPlus = layui.iconSelectedPlus;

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

            var editId = new URLSearchParams(window.location.search).get('id');
            var parentId = new URLSearchParams(window.location.search).get('parent_id') || 0;
            var defaultTerminal = new URLSearchParams(window.location.search).get('terminal') || '';
            var isEdit = !!editId;

            var menuData = null;
            var iconRendered = false;
            var currentTerminal = defaultTerminal || '';

            // ===== 上级菜单树形下拉（默认收起，+/- 展开收起，支持关键字过滤） =====
            var parentTreeData = null;

            function escapeHtmlAttr(s) {
                return String(s == null ? '' : s)
                    .replace(/&/g, '&amp;').replace(/"/g, '&quot;')
                    .replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }

            // 递归渲染树节点：子级默认收起（display:none），有子级的节点显示 +/- 切换图标
            function buildTreeNodes($ul, items, level) {
                if (!items || !items.length) return;
                items.forEach(function(item) {
                    if (item.type == 3) return;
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
                        buildTreeNodes($li.children('.parent-tree-children'), item.children, level + 1);
                    }
                });
            }

            function setToggleIcon($row, expanded) {
                var $t = $row.children('.parent-tree-toggle');
                if ($t.hasClass('layui-icon')) {
                    $t.toggleClass('layui-icon-addition', !expanded).toggleClass('layui-icon-subtraction', expanded);
                }
            }

            // 展开选中项的祖先链并切换对应 +/- 图标
            function expandAncestors($row) {
                $row.parents('li.parent-tree-item').each(function() {
                    $(this).children('.parent-tree-children').show();
                    setToggleIcon($(this).children('.parent-tree-row'), true);
                });
            }

            // 关键字过滤：命中节点及其祖先显示并自动展开；无关键字恢复默认收起并展开选中路径
            function filterTreeNode($li, keyword) {
                var $row = $li.children('.parent-tree-row');
                var selfHit = $row.find('.parent-tree-label').text().toLowerCase().indexOf(keyword) !== -1;
                var $children = $li.children('.parent-tree-children');
                var childHit = false;
                if ($children.length) {
                    $children.children('.parent-tree-item').each(function() {
                        if (filterTreeNode($(this), keyword)) childHit = true;
                    });
                }
                var visible = selfHit || childHit;
                $li.toggle(visible);
                if ($children.length) {
                    $children.toggle(childHit);
                    setToggleIcon($row, childHit);
                }
                return visible;
            }

            function filterTree() {
                var keyword = $.trim($('#parent_tree_keyword').val()).toLowerCase();
                if (!keyword) {
                    $('#parent_tree_list .parent-tree-item').show();
                    $('#parent_tree_list .parent-tree-children').hide();
                    $('#parent_tree_list .parent-tree-row .parent-tree-toggle')
                        .removeClass('layui-icon-subtraction').addClass('layui-icon-addition');
                    var $active = $('#parent_tree_list .parent-tree-row.active').first();
                    expandAncestors($active);
                    return;
                }
                $('#parent_tree_list > .parent-tree-item').each(function() {
                    filterTreeNode($(this), keyword);
                });
            }

            // 选中上级菜单：回填隐藏域与展示名称，面板内高亮
            function applyParentSelection(id) {
                id = String(id == null || id === '' ? '0' : id);
                if (!parentTreeData) {
                    // 树尚未加载：仅记录待选值，加载完成后回填展示
                    $('#parent_id').val(id);
                    return;
                }
                var $rows = $('#parent_tree_panel').find('.parent-tree-row');
                var $target = $rows.filter('[data-id="' + id + '"]').first();
                $rows.removeClass('active');
                if (id !== '0' && $target.length) {
                    $target.addClass('active');
                    $('#parent_id').val(id);
                    $('#parent_name').val($target.find('.parent-tree-label').text());
                } else {
                    $('#parent_id').val('0');
                    $('#parent_name').val('顶级菜单');
                }
                if ($('#parent_tree_panel').is(':visible')) {
                    filterTree();
                }
            }

            function renderParentTree(data) {
                parentTreeData = data;
                $('#parent_tree_keyword').val('');
                $('#parent_tree_list').empty();
                buildTreeNodes($('#parent_tree_list'), data, 0);
                renderParentTree.binded = renderParentTree.binded || false;
                if (!renderParentTree.binded) {
                    renderParentTree.binded = true;
                    // +/- 切换展开收起
                    $('#parent_tree_list').on('click', '.parent-tree-toggle', function(e) {
                        e.stopPropagation();
                        var $li = $(this).closest('.parent-tree-item');
                        var $children = $li.children('.parent-tree-children');
                        if ($children.is(':visible')) {
                            $children.hide();
                            setToggleIcon($li.children('.parent-tree-row'), false);
                        } else {
                            $children.show();
                            setToggleIcon($li.children('.parent-tree-row'), true);
                        }
                    });
                    // 点击名称选中
                    $('#parent_tree_list').on('click', '.parent-tree-row', function(e) {
                        e.stopPropagation();
                        applyParentSelection($(this).data('id'));
                        $('#parent_tree_panel').hide();
                    });
                    // 关键字过滤
                    $('#parent_tree_keyword').on('input', function() {
                        filterTree();
                    });
                    // 点击输入框开合面板
                    $('#parent_name').on('click', function() {
                        $('#parent_tree_panel').toggle();
                        if ($('#parent_tree_panel').is(':visible')) {
                            filterTree();
                        }
                    });
                    // 点击面板外部关闭
                    $(document).on('click', function(e) {
                        if (!$(e.target).closest('.parent-tree-wrap').length) {
                            $('#parent_tree_panel').hide();
                        }
                    });
                }
                applyParentSelection($('#parent_id').val() || '0');
            }

            function loadParentMenu(terminal) {
                var url = '/api/admin/menus/tree';
                if (terminal && terminal !== '') {
                    url += '?terminal_type=' + encodeURIComponent(terminal);
                }
                $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            renderParentTree(res.data);

                            if (menuData !== null || !isEdit) {
                                initForm();
                            }
                        }
                    }
                });
            }

            loadParentMenu(currentTerminal);

            function initForm() {
                if (isEdit && menuData) {
                    var d = menuData;
                    $('#id').val(d.id);
                    $('#name').val(d.name);
                    $('#path').val(d.path || '');
                    $('#component').val(d.component || '');
                    $('#permission_code').val(d.permission_code || '');
                    $('#open_type').val(d.open_type || '_iframe');
                    $('#sort').val(d.sort || 0);
                    $('#icon').val(d.icon || '');
                    $('#type').val(d.type || '1');
                    $('#terminal_type').val(d.terminal_type || defaultTerminal || 'admin');

                    if (d.visible == 1) {
                        $('#visible').prop('checked', true);
                    } else {
                        $('#visible').prop('checked', false);
                    }

                    if (d.status == 1) {
                        $('#status').prop('checked', true);
                    } else {
                        $('#status').prop('checked', false);
                    }

                    if (d.parent_id) {
                        applyParentSelection(d.parent_id);
                    }
                } else if (!isEdit) {
                    if (defaultTerminal) {
                        $('#terminal_type').val(defaultTerminal);
                    }
                    if (parentId) {
                        applyParentSelection(parentId);
                    }
                }

                form.render();

                if (!iconRendered) {
                    iconRendered = true;
                    iconSelectedPlus.render(".icon-selected1");
                }
            }

            $.ajax({
                url: '/api/admin/menus/terminals?per_page=100',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data && res.data.items && res.data.items.length > 0) {
                        var html = '<option value="">请选择终端</option>';
                        $.each(res.data.items, function(i, item) {
                            html += '<option value="' + item.type + '">' + item.name + '</option>';
                        });
                        $('#terminal_type').html(html);
                    }

                    form.on('select(terminal_type)', function(data) {
                        currentTerminal = data.value;
                        loadParentMenu(currentTerminal);
                    });

                    if (menuData !== null || !isEdit) {
                        initForm();
                    }
                }
            });

            if (isEdit) {
                $.ajax({
                    url: '/api/admin/menus/' + editId,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            menuData = res.data;
                            initForm();
                        } else {
                            layer.msg(res.message || '数据加载失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            } else {
                menuData = null;
            }

            form.on('submit(save)', function(data) {
                var formData = data.field;

                formData.visible = formData.visible === 'on' ? 1 : 0;
                formData.status = formData.status === 'on' ? 1 : 0;

                var iconVal = $('.icon-selected-plus-input').val();
                if (iconVal) {
                    formData.icon = iconVal;
                }

                var url = isEdit ? '/api/admin/menus/' + editId : '/api/admin/menus';
                var method = isEdit ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    type: method,
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(formData),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                parent.refresh();
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
                return false;
            });

            setTimeout(function() {
                if (menuData === null && !isEdit) {
                    initForm();
                }
            }, 1000);
        });
    </script>
</body>
</html>
