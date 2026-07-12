<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>分配权限</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}" />
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}" />
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}" />
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}" />
</head>
<style>
    .permission-group {
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f0f0f0;
    }
    .permission-group .group-title {
        margin-bottom: 10px;
        font-weight: bold;
        font-size: 14px;
    }
    .permission-group .group-items {
        padding: 0 20px;
    }
    .bottom {
        bottom: 0px;
    }
    #permissionArea {
        overflow: auto;
        height: 0;
    }
</style>

<body>
    <form class="layui-form" action="">
        <input type="hidden" id="roleId" name="role_id" value="">
        <div class="mainBox" id="permissionArea">
            <div class="main-container" id="permissionList"></div>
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
            $('#permissionArea').height(newHeight);

            $(window).resize(function() {
                var newHeight = $(window).height() - 80;
                $('#permissionArea').height(newHeight);
            });

            $.ajax({
                url: '/api/admin/roles/' + roleId + '/permissions',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        renderPermissions(res.data.all_permissions || [], res.data.selected_ids || []);
                    }
                }
            });

            function renderPermissions(permissions, selectedIds) {
                var grouped = {};
                permissions.forEach(function(item) {
                    var mod = item.module || '其他';
                    if (!grouped[mod]) grouped[mod] = [];
                    grouped[mod].push(item);
                });

                var html = '';
                for (var mod in grouped) {
                    html += '<div class="permission-group">';
                    html += '<div class="group-title"><input type="checkbox" lay-skin="primary" lay-filter="module-check" data-module="' + mod + '" title="' + mod + '"></div>';
                    html += '<div class="group-items">';
                    grouped[mod].forEach(function(item) {
                        var isChecked = selectedIds.indexOf(item.id) > -1 ? ' checked' : '';
                        html += '<input type="checkbox" name="permission_ids[]" value="' + item.id + '" data-module="' + mod + '" title="' + item.name + '"' + isChecked + '>';
                    });
                    html += '</div></div>';
                }
                $('#permissionList').html(html);
                form.render('checkbox');
            }

            form.on('checkbox(module-check)', function(obj) {
                var mod = $(this).data('module');
                $('input[data-module="' + mod + '"][name="permission_ids[]"]').prop('checked', obj.elem.checked);
                form.render('checkbox');
            });

            $('#selectAll').on('click', function() {
                $('input[name="permission_ids[]"]').prop('checked', true);
                form.render('checkbox');
            });

            $('#unselectAll').on('click', function() {
                $('input[name="permission_ids[]"]').prop('checked', false);
                form.render('checkbox');
            });

            form.on('submit(save)', function(data) {
                var ids = [];
                $('input[name="permission_ids[]"]:checked').each(function() {
                    ids.push(parseInt($(this).val()));
                });

                $.ajax({
                    url: '/api/admin/roles/' + roleId + '/permissions',
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ permission_ids: ids }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('权限分配成功', { icon: 1, time: 1000 }, function() {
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
