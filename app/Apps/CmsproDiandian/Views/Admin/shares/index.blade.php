<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>分享管理</title>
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
            <table id="share-table" lay-filter="share-table"></table>
        </div>
    </div>

    <script type="text/html" id="share-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="settings">
            <i class="fa fa-cog"></i> 分享设置
        </button>
    </script>

    @verbatim
    <script type="text/html" id="share-status-tpl">
        {{# if(d.status === 'completed'){ }}
            <span class="layui-badge layui-bg-green">已完成</span>
        {{# } else if(d.status === 'pending'){ }}
            <span class="layui-badge layui-bg-blue">待邀请</span>
        {{# } else if(d.status === 'expired'){ }}
            <span class="layui-badge layui-bg-gray">已过期</span>
        {{# } else { }}
            <span class="layui-badge">{{ d.status }}</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="share-bar">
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

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var SHARE_API = '/admin/cmspro/diandian/api/shares';
    var SETTINGS_API = '/admin/cmspro/diandian/api/share-settings';

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '分享者', field: 'sharer_name', align: 'center', minWidth: 120 },
        { title: '被邀请者', field: 'invitee_name', align: 'center', minWidth: 120 },
        { title: '分享时间', field: 'shared_at', align: 'center', width: 170 },
        { title: '被邀请时间', field: 'invited_at', align: 'center', width: 170 },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#share-status-tpl' },
        { title: '操作', toolbar: '#share-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#share-table',
        url: SHARE_API,
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#share-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports']
    });

    table.on('toolbar(share-table)', function(obj) {
        if (obj.event === 'settings') {
            window.openSettings();
        } else if (obj.event === 'refresh') {
            table.reload('share-table');
        }
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: [
                    { title: '删除', id: 'del' }
                ],
                click: function(menudata) {
                    if (menudata.id === 'del') {
                        window.removeShare(obj);
                    }
                }
            });
        }
    });

    window.openSettings = function() {
        layer.open({
            type: 1,
            title: '分享设置',
            area: ['500px', '380px'],
            content: '<div style="padding:20px">' +
                '<form class="layui-form" lay-filter="settingsForm">' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">分享获得星尘</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="share_stardust" lay-verify="required" class="layui-input" placeholder="分享者获得的星尘数量">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">每日分享次数</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="daily_share_limit" lay-verify="required" class="layui-input" placeholder="每天可分享次数">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">好友获得星尘</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="invitee_stardust" lay-verify="required" class="layui-input" placeholder="好友通过分享链接获得的星尘">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">分享者奖励</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="sharer_bonus" lay-verify="required" class="layui-input" placeholder="分享者获得的星尘奖励">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px">' +
                    '<button type="button" class="layui-btn" lay-submit lay-filter="settingsSubmit">保存</button>' +
                    '<button type="button" class="layui-btn layui-btn-primary" onclick="layer.closeAll()">取消</button>' +
                '</div>' +
                '</form></div>',
            success: function(layero, index) {
                // 加载当前设置
                $.get(SETTINGS_API, function(res) {
                    if (res.code === 0 && res.data) {
                        var d = res.data;
                        layero.find('[name="share_stardust"]').val(d.share_stardust || '');
                        layero.find('[name="daily_share_limit"]').val(d.daily_share_limit || '');
                        layero.find('[name="invitee_stardust"]').val(d.invitee_stardust || '');
                        layero.find('[name="sharer_bonus"]').val(d.sharer_bonus || '');
                        layui.form.render(null, 'settingsForm');
                    }
                });

                layui.form.on('submit(settingsSubmit)', function(d) {
                    var loading = layer.load();
                    $.ajax({
                        url: SETTINGS_API,
                        type: 'POST',
                        data: d.field,
                        success: function(r) {
                            layer.close(loading);
                            if (r.code === 0) {
                                layer.msg('保存成功', { icon: 1, time: 1000 });
                                layer.close(index);
                            } else {
                                layer.msg(r.msg || '保存失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layer.close(loading);
                            layer.msg('请求失败', { icon: 2 });
                        }
                    });
                    return false;
                });
            }
        });
    };

    window.removeShare = function(obj) {
        layer.confirm('确定要删除该分享记录？', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: SHARE_API + '/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('share-table');
                        });
                    } else {
                        layer.msg(res.msg || '删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };
});
</script>
</body>
</html>
