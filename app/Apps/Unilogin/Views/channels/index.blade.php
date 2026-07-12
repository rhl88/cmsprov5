<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>渠道管理</title>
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
            <form class="layui-form" lay-filter="channelFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:180px;">
                            <input type="text" name="keyword" placeholder="渠道名称/标识" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="1">启用</option>
                                <option value="0">禁用</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="channel-table" lay-filter="channel-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="channel-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增渠道</button>
</script>

<script type="text/html" id="channel-type-tpl">
@verbatim
{{# if(d.channel_type === 'oauth2'){ }}
    <span class="layui-badge layui-bg-blue">OAuth2</span>
{{# } else if(d.channel_type === 'oidc'){ }}
    <span class="layui-badge layui-bg-cyan">OIDC</span>
{{# } else if(d.channel_type === 'email_code'){ }}
    <span class="layui-badge layui-bg-green">邮箱验证码</span>
{{# } else if(d.channel_type === 'phone_code'){ }}
    <span class="layui-badge layui-bg-orange">手机验证码</span>
{{# } else { }}
    <span class="layui-badge">{{ d.channel_type }}</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="channel-callback-tpl">
@verbatim
{{# var callbackUrl = d.redirect_uri || (window.location.origin + '/api/auth/social/' + d.channel_code + '/callback'); }}
<span style="font-size:12px;color:#666;word-break:break-all;" title="{{ callbackUrl }}">{{ callbackUrl }}</span>
{{# if(!d.redirect_uri){ }}
<br><span style="font-size:11px;color:#999;">（默认）</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="channel-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="channel-bar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '渠道名称', field: 'channel_name', minWidth: 120 },
        { title: '渠道标识', field: 'channel_code', width: 120 },
        { title: '类型', field: 'channel_type', align: 'center', width: 90, templet: '#channel-type-tpl' },
        { title: '回调地址', field: 'redirect_uri', minWidth: 220, templet: '#channel-callback-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#channel-status-tpl' },
        { title: '排序', field: 'sort_order', align: 'center', width: 80, sort: true },
        { title: '操作', toolbar: '#channel-bar', align: 'center', width: 130, fixed: 'right' }
    ]];

    table.render({
        elem: '#channel-table',
        url: '/api/admin/unilogin/channels',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#channel-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('switch(channel-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/api/admin/unilogin/channels/' + id + '/status',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
        });
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('channel-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(channel-table)', function(obj) {
        if (obj.event === 'add') {
            openChannelForm('新增渠道', null);
        } else if (obj.event === 'refresh') {
            table.reload('channel-table');
        }
    });

    table.on('tool(channel-table)', function(obj) {
        if (obj.event === 'edit') {
            openChannelForm('编辑渠道', obj.data);
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此渠道？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/channels/' + obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('channel-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });

    function openChannelForm(title, data) {
        layer.open({
            type: 1,
            title: title,
            area: ['600px', '580px'],
            content: '<div style="padding:15px;">'
                + '<form class="layui-form" lay-filter="channelForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 渠道名称</label><div class="layui-input-block"><input type="text" name="channel_name" lay-verify="required" lay-reqtext="请输入渠道名称" placeholder="如：微信、QQ、GitHub" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 渠道标识</label><div class="layui-input-block"><input type="text" name="channel_code" lay-verify="required" lay-reqtext="请输入渠道标识" placeholder="如：wechat、qq、github" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 类型</label><div class="layui-input-block"><select name="channel_type" lay-verify="required"><option value="">请选择</option><option value="oauth2">OAuth2</option><option value="oidc">OIDC</option><option value="email_code">邮箱验证码</option><option value="phone_code">手机验证码</option></select></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Client ID</label><div class="layui-input-block"><input type="text" name="client_id" placeholder="应用Client ID" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Client Secret</label><div class="layui-input-block"><input type="text" name="client_secret" placeholder="应用Client Secret" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">授权端点</label><div class="layui-input-block"><input type="text" name="authorize_url" placeholder="Authorization URL" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Token端点</label><div class="layui-input-block"><input type="text" name="token_url" placeholder="Token URL" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">用户信息端点</label><div class="layui-input-block"><input type="text" name="userinfo_url" placeholder="Userinfo URL" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Scope</label><div class="layui-input-block"><input type="text" name="scope" placeholder="如：openid profile email" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">回调地址</label><div class="layui-input-block"><input type="text" name="redirect_uri" id="redirect_uri_input" placeholder="留空则使用默认回调地址" class="layui-input" autocomplete="off"><div id="callback-hint" style="margin-top:5px;font-size:12px;color:#999;display:none;"></div></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">排序</label><div class="layui-input-block"><input type="number" name="sort_order" value="0" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveChannel" lay-submit lay-filter="btnSaveChannel">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                var channelCode = data ? data.channel_code : '';
                var defaultCallback = window.location.origin + '/api/auth/social/' + (channelCode || '{channel_code}') + '/callback';
                var $hint = layero.find('#callback-hint');
                $hint.html('默认回调地址：<span style="color:#1e9fff;cursor:pointer;" id="copy-callback" title="点击复制">' + defaultCallback + '</span> <i class="fa fa-copy" style="color:#1e9fff;cursor:pointer;" id="copy-callback-icon" title="点击复制"></i>').show();
                layero.find('#copy-callback, #copy-callback-icon').on('click', function() {
                    var text = defaultCallback.replace('{channel_code}', channelCode || '{channel_code}');
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(text).then(function(){ layer.msg('已复制到剪贴板', {icon:1}); });
                    } else {
                        var ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); layer.msg('已复制到剪贴板', {icon:1});
                    }
                });
                if (data) {
                    form.val('channelForm', {
                        channel_name: data.channel_name,
                        channel_code: data.channel_code,
                        channel_type: data.channel_type,
                        client_id: data.client_id,
                        authorize_url: data.authorize_url,
                        token_url: data.token_url,
                        userinfo_url: data.userinfo_url,
                        scope: data.scope,
                        redirect_uri: data.redirect_uri,
                        sort_order: data.sort_order
                    });
                    layero.find('input[name="channel_code"]').prop('disabled', true);
                }
                form.render();
                layero.find('input[name="channel_code"]').on('input', function() {
                    var code = $(this).val();
                    var newCallback = window.location.origin + '/api/auth/social/' + (code || '{channel_code}') + '/callback';
                    layero.find('#copy-callback').text(newCallback);
                });
                form.on('submit(btnSaveChannel)', function(formData) {
                    var editId = data ? data.id : null;
                    var url = editId ? '/api/admin/unilogin/channels/' + editId : '/api/admin/unilogin/channels';
                    var method = editId ? 'PUT' : 'POST';
                    $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.closeAll(); table.reload('channel-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }
});
</script>
</body>
</html>
