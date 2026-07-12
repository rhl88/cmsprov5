<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>代理管理</title>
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
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-inline">
                    <label class="layui-form-label">代理类型</label>
                    <div class="layui-input-inline" style="width:120px;">
                        <select name="type">
                            <option value="">全部</option>
                            <option value="1">HTTP</option>
                            <option value="2">HTTPS</option>
                            <option value="3">SOCKS5</option>
                            <option value="4">SOCKS4</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-inline" style="width:120px;">
                        <select name="status">
                            <option value="">全部</option>
                            <option value="1">启用</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <label class="layui-form-label">可用性</label>
                    <div class="layui-input-inline" style="width:120px;">
                        <select name="is_alive">
                            <option value="">全部</option>
                            <option value="1">可用</option>
                            <option value="0">不可用</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button type="button" class="layui-btn layui-btn-primary" lay-submit lay-filter="btnSearch"><i class="layui-icon layui-icon-search"></i> 查询</button>
                    <button type="reset" class="layui-btn layui-btn-primary"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    <button type="button" class="layui-btn layui-btn-normal" id="btnProxySettings"><i class="layui-icon layui-icon-set"></i> 代理设置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="proxy-table" lay-filter="proxy-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbar">
@verbatim
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="layui-icon layui-icon-addition"></i> 新增代理</button>
    <button class="layui-btn layui-btn-warm layui-btn-sm" lay-event="import"><i class="layui-icon layui-icon-upload"></i> 批量导入</button>
    <button class="layui-btn layui-btn-normal layui-btn-sm" lay-event="batchCheck"><i class="layui-icon layui-icon-release"></i> 批量检测</button>
    <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchDel"><i class="layui-icon layui-icon-delete"></i> 批量删除</button>
@endverbatim
</script>

<script type="text/html" id="typeTpl">
@verbatim
    {{# if(d.type == 1){ }}<span class="layui-badge layui-bg-blue">HTTP</span>
    {{# } else if(d.type == 2){ }}<span class="layui-badge layui-bg-green">HTTPS</span>
    {{# } else if(d.type == 3){ }}<span class="layui-badge layui-bg-orange">SOCKS5</span>
    {{# } else if(d.type == 4){ }}<span class="layui-badge layui-bg-gray">SOCKS4</span>
    {{# } }}
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
    {{# if(d.status == 1){ }}<span class="layui-badge layui-bg-green">启用</span>
    {{# } else { }}<span class="layui-badge layui-bg-gray">禁用</span>
    {{# } }}
@endverbatim
</script>

<script type="text/html" id="aliveTpl">
@verbatim
    {{# if(d.is_alive == 1){ }}<span class="layui-badge layui-bg-green">可用</span>
    {{# } else { }}<span class="layui-badge layui-bg-red">不可用</span>
    {{# } }}
@endverbatim
</script>

<script type="text/html" id="barTpl">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="check">检测</a>
    {{# if(d.status == 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="toggle">禁用</a>
    {{# } else { }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle">启用</a>
    {{# } }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        layer = layui.layer,
        $ = layui.$;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var API = '/api/admin/cmspro/aistock/proxies';

    table.render({
        elem: '#proxy-table',
        url: API,
        toolbar: '#toolbar',
        cols: [[
            { type: 'checkbox', width: 50 },
            { type: 'numbers', width: 50 },
            { title: '名称', field: 'name', width: 120 },
            { title: '类型', field: 'type', width: 90, templet: '#typeTpl', align: 'center' },
            { title: '代理地址', field: 'host', minWidth: 150 },
            { title: '端口', field: 'port', width: 80, align: 'center' },
            { title: '认证', width: 80, align: 'center', templet: function(d){ return d.username ? '<span class="layui-badge layui-bg-blue">有</span>' : '-'; }},
            { title: '状态', field: 'status', width: 80, templet: '#statusTpl', align: 'center' },
            { title: '可用性', field: 'is_alive', width: 90, templet: '#aliveTpl', align: 'center' },
            { title: '成功/总数', width: 100, align: 'center', templet: function(d){ return d.success_count + '/' + d.total_count; }},
            { title: '平均响应', field: 'avg_response_ms', width: 100, align: 'center', templet: function(d){ return d.avg_response_ms > 0 ? d.avg_response_ms + 'ms' : '-'; }},
            { title: '最后检测', field: 'last_checked_at', width: 170, align: 'center' },
            { title: '操作', toolbar: '#barTpl', width: 240, align: 'center', fixed: 'right' }
        ]],
        skin: false,
        page: true,
        limit: 20,
        limits: [20, 50, 100],
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    // 搜索
    form.on('submit(btnSearch)', function(data) {
        table.reload('proxy-table', { where: data.field, page: {curr:1} });
        return false;
    });

    // 工具栏事件
    table.on('toolbar(proxy-table)', function(obj) {
        if (obj.event === 'add') {
            openForm('新增代理');
        } else if (obj.event === 'import') {
            openImport();
        } else if (obj.event === 'batchCheck') {
            layer.confirm('确定批量检测所有启用代理的可用性？将逐个检测，请耐心等待。', {icon:3}, function(idx) {
                layer.close(idx);
                // 先获取待检测代理ID列表
                $.post(API + '/batch-check', function(res) {
                    if (res.code !== 0 || !res.data || res.data.length === 0) {
                        layer.msg('没有需要检测的代理', {icon:2});
                        return;
                    }
                    var ids = res.data;
                    var total = ids.length;
                    var aliveCount = 0;
                    var deadCount = 0;
                    var current = 0;

                    // 打开进度弹窗
                    var progressIdx = layer.open({
                        type: 1,
                        title: '批量检测进度',
                        area: ['400px', '160px'],
                        closeBtn: 0,
                        shade: [0.3, '#000'],
                        content: '<div style="padding:20px;text-align:center;">' +
                            '<div id="batchProgress" style="font-size:16px;margin-bottom:10px;">检测中 0/' + total + '</div>' +
                            '<div style="background:#f2f2f2;border-radius:10px;height:20px;overflow:hidden;">' +
                            '<div id="batchProgressBar" style="background:#5FB878;height:100%;width:0%;transition:width 0.3s;border-radius:10px;"></div>' +
                            '</div></div>'
                    });

                    // 逐个检测
                    function checkNext() {
                        if (current >= total) {
                            layer.close(progressIdx);
                            layer.msg('检测完成：可用 ' + aliveCount + ' 个，不可用 ' + deadCount + ' 个', {icon:1, time:3000});
                            table.reload('proxy-table');
                            return;
                        }
                        var id = ids[current];
                        current++;
                        $('#batchProgress').text('检测中 ' + current + '/' + total);
                        $('#batchProgressBar').css('width', Math.round(current / total * 100) + '%');

                        $.post(API + '/' + id + '/check', function(checkRes) {
                            if (checkRes.data && checkRes.data.alive) {
                                aliveCount++;
                            } else {
                                deadCount++;
                            }
                            checkNext();
                        }).fail(function() {
                            deadCount++;
                            checkNext();
                        });
                    }
                    checkNext();
                }).fail(function() { layer.msg('获取代理列表失败', {icon:2}); });
            });
        } else if (obj.event === 'batchDel') {
            var checkData = table.checkStatus('proxy-table').data;
            if (checkData.length === 0) {
                layer.msg('请先选择要删除的代理', {icon:2});
                return;
            }
            var ids = checkData.map(function(item){ return item.id; });
            layer.confirm('确定删除选中的 ' + ids.length + ' 条代理？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: API + '/batch-destroy',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ ids: ids }),
                    success: function(res) {
                        layer.msg(res.message, {icon: res.code === 0 ? 1 : 2});
                        table.reload('proxy-table');
                    },
                    error: function() { layer.msg('删除失败', {icon:2}); }
                });
            });
        }
    });

    // 行操作
    table.on('tool(proxy-table)', function(obj) {
        var d = obj.data;
        if (obj.event === 'edit') {
            openForm('编辑代理', d);
        } else if (obj.event === 'check') {
            var loadIdx = layer.load(1, {shade:[0.3,'#000']});
            $.post(API + '/' + d.id + '/check', function(res) {
                layer.close(loadIdx);
                layer.msg(res.message, {icon: res.data && res.data.alive ? 1 : 2});
                table.reload('proxy-table');
            }).fail(function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); });
        } else if (obj.event === 'toggle') {
            var newStatus = d.status == 1 ? 0 : 1;
            var label = newStatus == 1 ? '启用' : '禁用';
            layer.confirm('确定' + label + '该代理？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: API + '/' + d.id,
                    type: 'PUT',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        type: d.type, host: d.host, port: d.port,
                        username: d.username || '', password: d.password || '',
                        status: newStatus, name: d.name, sort: d.sort || 0, remark: d.remark || ''
                    }),
                    success: function(res) {
                        layer.msg(res.message, {icon: res.code === 0 ? 1 : 2});
                        table.reload('proxy-table');
                    }
                });
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除该代理？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: API + '/' + d.id,
                    type: 'DELETE',
                    success: function(res) {
                        layer.msg(res.message, {icon: res.code === 0 ? 1 : 2});
                        table.reload('proxy-table');
                    }
                });
            });
        }
    });

    // 新增/编辑表单
    function openForm(title, data) {
        var d = data || {};
        var html = '<form class="layui-form" lay-filter="proxyForm" style="padding:20px 30px 0;">';
        html += '<div class="layui-form-item"><label class="layui-form-label">名称</label><div class="layui-input-block"><input type="text" name="name" value="' + (d.name||'') + '" class="layui-input" placeholder="代理名称，如：HTTP代理"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">代理类型</label><div class="layui-input-block"><select name="type" lay-filter="proxyType">';
        html += '<option value="1"' + (d.type==1?' selected':'') + '>HTTP</option>';
        html += '<option value="2"' + (d.type==2?' selected':'') + '>HTTPS</option>';
        html += '<option value="3"' + (d.type==3?' selected':'') + '>SOCKS5</option>';
        html += '<option value="4"' + (d.type==4?' selected':'') + '>SOCKS4</option>';
        html += '</select></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">代理地址</label><div class="layui-input-block"><input type="text" name="host" value="' + (d.host||'') + '" class="layui-input" placeholder="IP地址或域名" lay-verify="required"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">端口</label><div class="layui-input-block"><input type="number" name="port" value="' + (d.port||'') + '" class="layui-input" placeholder="端口号" lay-verify="required"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">用户名</label><div class="layui-input-block"><input type="text" name="username" value="' + (d.username||'') + '" class="layui-input" placeholder="无需认证可留空"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">密码</label><div class="layui-input-block"><input type="password" name="password" value="' + (d.password||'') + '" class="layui-input" placeholder="无需认证可留空"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">排序</label><div class="layui-input-block"><input type="number" name="sort" value="' + (d.sort||0) + '" class="layui-input" placeholder="数字越小越靠前"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">备注</label><div class="layui-input-block"><textarea name="remark" class="layui-textarea" placeholder="备注信息">' + (d.remark||'') + '</textarea></div></div>';
        html += '<div class="layui-form-item" style="text-align:center;margin-top:20px;">';
        html += '<button type="button" class="layui-btn" lay-submit lay-filter="proxySubmit">保存</button>';
        html += '<button type="button" class="layui-btn layui-btn-primary" id="btnCancel">取消</button>';
        html += '</div></form>';

        var idx = layer.open({
            type: 1,
            title: title,
            area: ['500px', '520px'],
            content: html,
            success: function(layero) {
                form.render('select', 'proxyForm');
                form.on('submit(proxySubmit)', function(formData) {
                    var url = d.id ? API + '/' + d.id : API;
                    var method = d.id ? 'PUT' : 'POST';
                    $.ajax({
                        url: url,
                        type: method,
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg(res.message, {icon:1});
                                layer.close(idx);
                                table.reload('proxy-table');
                            } else {
                                layer.msg(res.message || '操作失败', {icon:2});
                            }
                        },
                        error: function(xhr) {
                            var msg = xhr.responseJSON ? (xhr.responseJSON.message || '操作失败') : '网络错误';
                            layer.msg(msg, {icon:2});
                        }
                    });
                    return false;
                });
                $('#btnCancel', layero).on('click', function() { layer.close(idx); });
            }
        });
    }

    // 批量导入
    function openImport() {
        var html = '<form class="layui-form" lay-filter="importForm" style="padding:20px 30px 0;">';
        html += '<div class="layui-form-item"><label class="layui-form-label">代理类型</label><div class="layui-input-block"><select name="type">';
        html += '<option value="1">HTTP</option>';
        html += '<option value="2">HTTPS</option>';
        html += '<option value="3">SOCKS5</option>';
        html += '<option value="4">SOCKS4</option>';
        html += '</select></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">代理列表</label><div class="layui-input-block">';
        html += '<textarea name="content" class="layui-textarea" style="height:200px;" placeholder="每行一个代理，支持以下格式：&#10;host:port&#10;host:port:username:password&#10;username:password@host:port"></textarea>';
        html += '</div></div>';
        html += '<div class="layui-form-item" style="text-align:center;margin-top:10px;">';
        html += '<button type="button" class="layui-btn" lay-submit lay-filter="importSubmit">导入</button>';
        html += '<button type="button" class="layui-btn layui-btn-primary" id="btnImportCancel">取消</button>';
        html += '</div></form>';

        var idx = layer.open({
            type: 1,
            title: '批量导入代理',
            area: ['550px', '420px'],
            content: html,
            success: function(layero) {
                form.render('select', 'importForm');
                form.on('submit(importSubmit)', function(formData) {
                    if (!formData.field.content || !formData.field.content.trim()) {
                        layer.msg('请输入代理列表', {icon:2});
                        return false;
                    }
                    var loadIdx = layer.load(1);
                    $.ajax({
                        url: API + '/import',
                        type: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            layer.close(loadIdx);
                            if (res.code === 0) {
                                layer.msg(res.message, {icon:1});
                                layer.close(idx);
                                table.reload('proxy-table');
                            } else {
                                layer.msg(res.message || '导入失败', {icon:2});
                            }
                        },
                        error: function() { layer.close(loadIdx); layer.msg('导入失败', {icon:2}); }
                    });
                    return false;
                });
                $('#btnImportCancel', layero).on('click', function() { layer.close(idx); });
            }
        });
    }

    // 代理设置
    $('#btnProxySettings').on('click', function() {
        $.get(API + '/settings', function(res) {
            var cfg = res.data || {};
            var enabled = cfg.proxy_enabled === '1';
            var mode = cfg.proxy_mode || 'round_robin';

            var html = '<form class="layui-form" lay-filter="settingsForm" style="padding:20px 30px 0;">';
            html += '<div class="layui-form-item"><label class="layui-form-label">启用代理</label><div class="layui-input-block">';
            html += '<input type="checkbox" name="proxy_enabled" lay-skin="switch" lay-text="开启|关闭" value="1"' + (enabled ? ' checked' : '') + '>';
            html += '</div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">代理模式</label><div class="layui-input-block">';
            html += '<input type="radio" name="proxy_mode" value="round_robin" title="轮询IP（按顺序使用代理）"' + (mode === 'round_robin' ? ' checked' : '') + '>';
            html += '<input type="radio" name="proxy_mode" value="random" title="随机IP（随机选择代理）"' + (mode === 'random' ? ' checked' : '') + '>';
            html += '</div></div>';
            html += '<div class="layui-form-item" style="text-align:center;margin-top:20px;">';
            html += '<button type="button" class="layui-btn" lay-submit lay-filter="settingsSubmit">保存</button>';
            html += '<button type="button" class="layui-btn layui-btn-primary" id="btnSettingsCancel">取消</button>';
            html += '</div></form>';

            var idx = layer.open({
                type: 1,
                title: '代理设置',
                area: ['480px', '280px'],
                content: html,
                success: function(layero) {
                    form.render(null, 'settingsForm');
                    form.on('submit(settingsSubmit)', function(formData) {
                        var data = formData.field;
                        data.proxy_enabled = data.proxy_enabled === '1' ? '1' : '0';
                        $.ajax({
                            url: API + '/settings',
                            type: 'POST',
                            contentType: 'application/json',
                            data: JSON.stringify(data),
                            success: function(res) {
                                if (res.code === 0) {
                                    layer.msg('保存成功', {icon:1});
                                    layer.close(idx);
                                } else {
                                    layer.msg(res.message || '保存失败', {icon:2});
                                }
                            },
                            error: function() { layer.msg('保存失败', {icon:2}); }
                        });
                        return false;
                    });
                    $('#btnSettingsCancel', layero).on('click', function() { layer.close(idx); });
                }
            });
        });
    });
});</script>
</body>
</html>
