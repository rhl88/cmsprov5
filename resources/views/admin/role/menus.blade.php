<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>分配菜单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}" />
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}" />
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}" />
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}" />
</head>
<style>
    .bottom {
        bottom: 0px;
    }
    #menuArea {
        overflow: auto;
        height: 0;
        padding: 10px;
    }
    .menu-tree {
        padding-left: 20px;
    }
    .menu-item {
        margin: 4px 0;
    }
    .menu-item .menu-label {
        cursor: pointer;
        display: inline-block;
        line-height: 28px;
    }
    .menu-children {
        border-left: 1px dashed #e6e6e6;
        margin-left: 8px;
        padding-left: 12px;
    }
</style>

<body>
    <form class="layui-form" action="">
        <input type="hidden" id="roleId" name="role_id" value="">
        <div class="mainBox" id="menuArea">
            <div class="main-container" id="menuList"></div>
        </div>
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="button" class="layui-btn layui-btn-sm" id="selectAll">
                    <i class="layui-icon layui-icon-ok-circle"></i> 全选
                </button>
                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="unselectAll">
                    <i class="layui-icon layui-icon-close-fill"></i> 取消全选
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
        layui.use(['form', 'jquery'], function() {
            var form = layui.form;
            var $ = layui.jquery;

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

            var roleId = new URLSearchParams(window.location.search).get('id');
            $('#roleId').val(roleId);

            var newHeight = $(window).height() - 80;
            $('#menuArea').height(newHeight);

            $(window).resize(function() {
                $('#menuArea').height($(window).height() - 80);
            });

            $.ajax({
                url: '/api/admin/roles/' + roleId + '/menus',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        buildTree(res.data.all_menus || [], res.data.selected_ids || []);
                    }
                }
            });

            function buildTree(menus, selectedIds) {
                function getChildren(parentId) {
                    return menus.filter(function(m) { return (m.parent_id || 0) == parentId; });
                }

                function renderNode(item, selectedIds) {
                    var isChecked = selectedIds.indexOf(item.id) > -1 ? ' checked' : '';
                    var children = getChildren(item.id);
                    var html = '<div class="menu-item">';
                    html += '<input type="checkbox" name="menu_ids[]" value="' + item.id + '" title="' + item.name + '"' + isChecked + ' lay-skin="primary">';
                    if (children.length > 0) {
                        html += '<div class="menu-children">';
                        children.forEach(function(child) {
                            html += renderNode(child, selectedIds);
                        });
                        html += '</div>';
                    }
                    html += '</div>';
                    return html;
                }

                var roots = getChildren(0);
                var html = '';
                roots.forEach(function(item) {
                    html += renderNode(item, selectedIds);
                });
                $('#menuList').html(html);
                form.render('checkbox');
            }

            $('#selectAll').on('click', function() {
                $('input[name="menu_ids[]"]').prop('checked', true);
                form.render('checkbox');
            });

            $('#unselectAll').on('click', function() {
                $('input[name="menu_ids[]"]').prop('checked', false);
                form.render('checkbox');
            });

            form.on('submit(save)', function(data) {
                var ids = [];
                $('input[name="menu_ids[]"]:checked').each(function() {
                    ids.push(parseInt($(this).val()));
                });

                $.ajax({
                    url: '/api/admin/roles/' + roleId + '/menus',
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ menu_ids: ids }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('菜单分配成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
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
        });
    </script>
</body>
</html>
