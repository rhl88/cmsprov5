<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>用户中心 - 从站管理</title>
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
                        <input type="text" name="keyword" placeholder="站点名称/地址" class="layui-input">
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
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="app-query">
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
            <table id="app-table" lay-filter="app-table"></table>
        </div>
    </div>

    <script type="text/html" id="app-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增从站
        </button>
    </script>

    @verbatim
    <script type="text/html" id="app-status-tpl">
        {{# if(d.status == 1){ }}
        <span class="layui-badge layui-bg-green">启用</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">禁用</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="app-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
            <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="reset-secret">重置密钥</a>
            <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle-status">启用/禁用</a>
            <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
        </div>
    </script>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '站点名称', field: 'app_name', align: 'center', minWidth: 140 },
            { title: '站点地址', field: 'site_url', align: 'center', minWidth: 200 },
            { title: '回调地址', field: 'callback_url', align: 'center', minWidth: 200 },
            { title: '同步回调地址', field: 'sync_callback_url', align: 'center', minWidth: 200 },
            { title: '授权范围', field: 'allowed_scopes', align: 'center', width: 140 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#app-status-tpl' },
            { title: '最后同步', field: 'last_sync_at', align: 'center', width: 170 },
            { title: '操作', toolbar: '#app-bar', align: 'center', width: 260, fixed: 'right' }
        ]];

        table.render({
            elem: '#app-table',
            url: '/admin/cmspro/usercenter/api/apps',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 15,
                limits: [10, 15, 20, 50]
            },
            cols: cols,
            skin: false,
            toolbar: '#app-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.count || 0,
                    "data": res.data || []
                };
            }
        });

        // 搜索
        form.on('submit(app-query)', function(data) {
            table.reload('app-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        // 工具栏事件
        table.on('toolbar(app-table)', function(obj) {
            if (obj.event === 'add') {
                openAppForm();
            } else if (obj.event === 'refresh') {
                table.reload('app-table');
            }
        });

        // 行操作事件
        table.on('tool(app-table)', function(obj) {
            var data = obj.data;
            if (obj.event === 'edit') {
                openAppForm(data);
            } else if (obj.event === 'reset-secret') {
                resetSecret(data);
            } else if (obj.event === 'toggle-status') {
                toggleStatus(data);
            } else if (obj.event === 'del') {
                deleteApp(data);
            }
        });

        // 新增/编辑弹窗
        function openAppForm(data) {
            var isEdit = !!data;
            var html = '<form class="layui-form" lay-filter="app-edit-form" style="padding:20px;">'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label">站点名称</label>'
                + '<div class="layui-input-block"><input type="text" name="app_name" lay-verify="required" placeholder="请输入站点名称" class="layui-input" value="' + (isEdit ? (data.app_name || '') : '') + '"></div>'
                + '</div>'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label">站点地址</label>'
                + '<div class="layui-input-block"><input type="text" name="site_url" lay-verify="required|url" id="uc-site-url" placeholder="https://slave.example.com" class="layui-input" value="' + (isEdit ? (data.site_url || '') : '') + '"></div>'
                + '<div class="layui-form-mid layui-word-aux">SSO登录地址：站点地址/usercenter/login</div>'
                + '</div>'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label">回调地址</label>'
                + '<div class="layui-input-block"><input type="text" name="callback_url" lay-verify="required|url" id="uc-callback-url" placeholder="https://slave.example.com/usercenter/callback" class="layui-input" value="' + (isEdit ? (data.callback_url || '') : '') + '"></div>'
                + '</div>'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label">同步回调</label>'
                + '<div class="layui-input-block"><input type="text" name="sync_callback_url" lay-verify="url" id="uc-sync-callback-url" placeholder="https://slave.example.com/usercenter/sync" class="layui-input" value="' + (isEdit ? (data.sync_callback_url || '') : '') + '"></div>'
                + '</div>'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label">授权范围</label>'
                + '<div class="layui-input-block"><input type="text" name="allowed_scopes" placeholder="user,points,finance" class="layui-input" value="' + (isEdit ? (data.allowed_scopes || 'user,points,finance') : 'user,points,finance') + '"></div>'
                + '</div>'
                + '<div class="layui-form-item">'
                + '<div class="layui-input-block"><button class="layui-btn" lay-submit lay-filter="app-edit-submit">保存</button></div>'
                + '</div>'
                + '</form>';

            layer.open({
                type: 1,
                title: isEdit ? '编辑从站' : '新增从站',
                shade: 0.1,
                area: ['550px', '480px'],
                content: html,
                success: function(layero) {
                    form.render(null, 'app-edit-form');
                    // 站点地址失焦时自动填充回调地址
                    $('#uc-site-url').on('blur', function() {
                        var url = $.trim($(this).val());
                        if (url && !isEdit) {
                            var base = url.replace(/\/+$/, '');
                            $('#uc-callback-url').val(base + '/usercenter/callback');
                            $('#uc-sync-callback-url').val(base + '/usercenter/sync');
                        }
                    });
                }
            });

            // 监听表单提交（延迟绑定避免重复）
            form.on('submit(app-edit-submit)', function(formData) {
                var loading = layer.load();
                var ajaxOpts = {
                    dataType: 'json',
                    data: formData.field,
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            if (!isEdit && res.data) {
                                // 新增成功，展示 App ID 和 App Secret
                                layer.closeAll('page');
                                var secretHtml = '<div style="padding:20px;">'
                                    + '<div class="layui-form-item">'
                                    + '<label class="layui-form-label">App ID</label>'
                                    + '<div class="layui-input-block"><input type="text" class="layui-input" value="' + res.data.app_id + '" readonly onclick="this.select()"></div>'
                                    + '</div>'
                                    + '<div class="layui-form-item">'
                                    + '<label class="layui-form-label">App Secret</label>'
                                    + '<div class="layui-input-block"><input type="text" class="layui-input" value="' + res.data.app_secret + '" readonly onclick="this.select()"></div>'
                                    + '</div>'
                                    + '<div class="layui-form-item" style="color:#FF5722;font-size:13px;">'
                                    + '<div class="layui-input-block">密钥仅此一次可见，请立即保存！关闭后无法再次查看。</div>'
                                    + '</div>'
                                    + '</div>';
                                layer.open({
                                    type: 1,
                                    title: '创建成功 - 请保存密钥',
                                    shade: 0.1,
                                    area: ['550px', '300px'],
                                    content: secretHtml
                                });
                            } else {
                                layer.closeAll('page');
                                layer.msg('保存成功', { icon: 1, time: 1500 });
                            }
                            table.reload('app-table');
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                };

                if (isEdit) {
                    ajaxOpts.url = '/admin/cmspro/usercenter/api/apps/' + data.id;
                    ajaxOpts.type = 'PUT';
                } else {
                    ajaxOpts.url = '/admin/cmspro/usercenter/api/apps';
                    ajaxOpts.type = 'POST';
                }
                $.ajax(ajaxOpts);
                return false;
            });
        }

        // 重置密钥
        function resetSecret(data) {
            layer.confirm('确定要重置该从站的密钥？重置后旧密钥立即失效！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/admin/cmspro/usercenter/api/apps/' + data.id + '/reset-secret',
                    type: 'POST',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0 && res.data) {
                            var secretHtml = '<div style="padding:20px;">'
                                + '<div class="layui-form-item">'
                                + '<label class="layui-form-label">新密钥</label>'
                                + '<div class="layui-input-block"><input type="text" class="layui-input" value="' + res.data.app_secret + '" readonly onclick="this.select()"></div>'
                                + '</div>'
                                + '<div class="layui-form-item" style="color:#FF5722;font-size:13px;">'
                                + '<div class="layui-input-block">密钥仅此一次可见，请立即保存！关闭后无法再次查看。</div>'
                                + '</div>'
                                + '</div>';
                            layer.open({
                                type: 1,
                                title: '密钥已重置 - 请保存新密钥',
                                shade: 0.1,
                                area: ['550px', '250px'],
                                content: secretHtml
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            });
        }

        // 启用/禁用
        function toggleStatus(data) {
            var newStatus = data.status == 1 ? 0 : 1;
            var statusText = newStatus === 1 ? '启用' : '禁用';
            layer.confirm('确定要' + statusText + '该从站？', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/admin/cmspro/usercenter/api/apps/' + data.id + '/status',
                    type: 'PUT',
                    dataType: 'json',
                    data: { status: newStatus },
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg(statusText + '成功', { icon: 1, time: 1500 }, function() {
                                table.reload('app-table');
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            });
        }

        // 删除
        function deleteApp(data) {
            layer.confirm('确定要删除该从站？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/admin/cmspro/usercenter/api/apps/' + data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1500 }, function() {
                                table.reload('app-table');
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
        }
    });
</script>
</body>
</html>
