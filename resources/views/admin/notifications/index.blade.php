<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>通知中心</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="level">
                            <option value="">全部级别</option>
                            <option value="info">info</option>
                            <option value="success">success</option>
                            <option value="warning">warning</option>
                            <option value="error">error</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="is_read">
                            <option value="">全部状态</option>
                            <option value="0">未读</option>
                            <option value="1">已读</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="source">
                            <option value="">全部来源</option>
                            <option value="system">系统</option>
                            <option value="app">应用</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="notify-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
                <div class="layui-inline" style="float: right;">
                    <button type="button" class="layui-btn layui-btn-md layui-btn-normal" id="btn-read-all">
                        <i class="layui-icon layui-icon-ok-circle"></i> 全部已读
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="notify-table" lay-filter="notify-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="notify-level-tpl">
        {{# if (d.level === 'success') { }}<span style="color:#16b777;">success</span>
        {{# } else if (d.level === 'warning') { }}<span style="color:#ffb800;">warning</span>
        {{# } else if (d.level === 'error') { }}<span style="color:#ff5722;">error</span>
        {{# } else if (d.level === 'info') { }}<span style="color:#1e9fff;">info</span>
        {{# } else { }}<span style="color:#999;">{{ d.level }}</span>{{# } }}
    </script>

    <script type="text/html" id="notify-bar">
        {{# if (!d.is_read) { }}
        <a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="read">标记已读</a>
        {{# } }}
        <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'layer'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var layer = layui.layer;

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

        // 重置后原生 select 值已还原，需重新渲染以同步 Layui 显示
        $('form').on('reset', function() {
            setTimeout(function() {
                form.render('select');
            }, 0);
        });

        // 筛选查询
        form.on('submit(notify-query)', function(data) {
            table.reload('notify-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.render({
            elem: '#notify-table',
            url: '/api/admin/notifications',
            request: { pageName: 'page', limitName: 'per_page' },
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
                { title: '标题', field: 'title', align: 'center', minWidth: 200 },
                { title: '级别', field: 'level', align: 'center', width: 100, templet: '#notify-level-tpl' },
                { title: '来源', field: 'app_id', align: 'center', width: 140, templet: function(d) {
                    return d.app_id ? d.app_id : '系统';
                }},
                { title: '时间', field: 'create_time', align: 'center', width: 170, sort: true },
                { title: '状态', field: 'is_read', align: 'center', width: 90, templet: function(d) {
                    return d.is_read ? '已读' : '<span style="color:#ff5722;">未读</span>';
                }},
                { title: '操作', toolbar: '#notify-bar', align: 'center', width: 170, fixed: 'right' }
            ]],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        table.on('toolbar(notify-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('notify-table');
            }
        });

        // HTML 转义（详情弹层渲染用）
        function esc(s) {
            return $('<div>').text(s == null ? '' : String(s)).html()
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        var LEVEL_COLORS = { info: '#1e9fff', success: '#16b777', warning: '#ffb800', error: '#ff5722' };

        // 详情层跳转：本页为 iframe，需调用父级 PearAdmin 新开页签
        function openLink(url) {
            try {
                parent.PearAdmin.changePage({ id: 'notify_' + Date.now(), title: '详情', url: url, type: '_iframe', close: true });
            } catch (e) {
                window.open(url, '_blank');
            }
        }

        // 通知详情弹层：点击行弹出，maxmin 支持最小化/最大化；点开即标记已读；有 link 时保留「前往处理」按钮
        var detailLayerIndex = null;
        function openNotifyDetail(n) {
            var levelColor = LEVEL_COLORS[n.level] || LEVEL_COLORS.info;
            var html =
                '<div style="padding:16px 18px 10px;">' +
                    '<div style="font-size:15px;font-weight:600;color:#333;line-height:1.5;word-break:break-all;">' + esc(n.title) + '</div>' +
                    '<div style="margin:10px 0 12px;font-size:12px;color:#999;">' +
                        '<span style="color:' + levelColor + ';">●</span> ' + esc(n.level) +
                        ' &nbsp;·&nbsp; 来源：' + esc(n.app_id || '系统') +
                        ' &nbsp;·&nbsp; ' + esc(n.create_time || '') +
                    '</div>' +
                    '<div style="min-height:100px;font-size:13px;color:#555;line-height:1.8;white-space:pre-wrap;word-break:break-all;">' +
                        (esc(n.content) || '<span style="color:#bbb;">（无正文内容）</span>') +
                    '</div>' +
                '</div>';

            // 连续点击多行时只保留一个详情层
            if (detailLayerIndex !== null) {
                layer.close(detailLayerIndex);
                detailLayerIndex = null;
            }

            var opts = {
                type: 1,
                title: '通知详情',
                area: ['420px', '480px'],
                maxmin: true,
                shade: 0.1,
                content: html
            };
            if (n.link) {
                opts.btn = ['前往处理', '关闭'];
                opts.yes = function(index) {
                    layer.close(index);
                    openLink(n.link);
                };
            }
            detailLayerIndex = layer.open(opts);

            // 点开即读：未读通知标记已读并刷新列表（状态列/操作列同步）
            if (!n.is_read) {
                $.ajax({
                    url: '/api/admin/notifications/' + n.id + '/read',
                    type: 'POST',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            table.reload('notify-table');
                        }
                    }
                });
            }
        }

        // 点击行：弹出通知详情（操作列按钮点击会冒泡触发 row，用标记避免误弹）
        var toolClicked = false;
        table.on('row(notify-table)', function(obj) {
            if (toolClicked) { toolClicked = false; return; }
            openNotifyDetail(obj.data);
        });

        // 行操作：标记已读 / 删除
        table.on('tool(notify-table)', function(obj) {
            toolClicked = true;
            if (obj.event === 'read') {
                markRead(obj.data.id);
            } else if (obj.event === 'del') {
                removeNotify(obj.data.id);
            }
        });

        // 标记单条已读
        function markRead(id) {
            $.ajax({
                url: '/api/admin/notifications/' + id + '/read',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('已读', { icon: 1, time: 1000 }, function() {
                            table.reload('notify-table');
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            });
        }

        // 删除单条通知（二次确认）
        function removeNotify(id) {
            layer.confirm('确定要删除该通知吗？', {
                icon: 3,
                title: '确认删除',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/notifications/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('notify-table');
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        }

        // 全部已读
        $('#btn-read-all').on('click', function() {
            $.ajax({
                url: '/api/admin/notifications/read-all',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('全部已读', { icon: 1, time: 1000 }, function() {
                            table.reload('notify-table');
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            });
        });
    });
</script>
</body>
</html>
