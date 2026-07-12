<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用管理</title>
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
            <form class="layui-form" lay-filter="appFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:180px;">
                            <input type="text" name="keyword" placeholder="应用名称/标识" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="0">禁用</option>
                                <option value="1">启用</option>
                                <option value="2">待审核</option>
                                <option value="3">已驳回</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="app-table" lay-filter="app-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="app-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增应用</button>
</script>

<script type="text/html" id="app-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">启用</span>
{{# } else if(d.status == 0){ }}
    <span class="layui-badge layui-bg-gray">禁用</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge layui-bg-blue">待审核</span>
{{# } else if(d.status == 3){ }}
    <span class="layui-badge">已驳回</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="app-secret-tpl">
@verbatim
{{# if(d.app_secret){ }}
    <span>{{ d.app_secret.substring(0, 8) }}...</span>
{{# } else { }}
    <span style="color:#999;">未设置</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="app-bar">
@verbatim
{{# if(d.status == 2){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="review">审核</a>
{{# } }}
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="resetSecret">重置密钥</a>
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
        { title: '应用名称', field: 'app_name', minWidth: 120 },
        { title: '应用标识', field: 'app_code', width: 120 },
        { title: '应用密钥', field: 'app_secret', width: 130, templet: '#app-secret-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#app-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170 },
        { title: '操作', toolbar: '#app-bar', align: 'center', width: 200, fixed: 'right' }
    ]];

    table.render({
        elem: '#app-table',
        url: '/api/admin/unilogin/apps',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#app-toolbar',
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

    form.on('submit(btnSearch)', function(data) {
        table.reload('app-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(app-table)', function(obj) {
        if (obj.event === 'add') {
            openAppForm('新增应用', null);
        } else if (obj.event === 'refresh') {
            table.reload('app-table');
        }
    });

    table.on('tool(app-table)', function(obj) {
        if (obj.event === 'edit') {
            openAppForm('编辑应用', obj.data);
        } else if (obj.event === 'review') {
            openReviewForm(obj.data);
        } else if (obj.event === 'resetSecret') {
            layer.confirm('重置密钥后旧密钥将立即失效，确定重置？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/apps/' + obj.data.id + '/secret', type:'PUT', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.alert('新密钥：<code style="user-select:all;">' + (res.data.app_secret || '') + '</code><br><span style="color:#ff5722;">请妥善保存，此密钥仅显示一次</span>', {title:'密钥已重置'});
                            table.reload('app-table');
                        } else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此应用？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/apps/' + obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('app-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });

    function openAppForm(title, data) {
        layer.open({
            type: 1,
            title: title,
            area: ['600px', '550px'],
            content: '<div style="padding:15px;">'
                + '<form class="layui-form" lay-filter="appForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 应用名称</label><div class="layui-input-block"><input type="text" name="app_name" lay-verify="required" lay-reqtext="请输入应用名称" placeholder="请输入应用名称" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 应用标识</label><div class="layui-input-block"><input type="text" name="app_code" lay-verify="required" lay-reqtext="请输入应用标识" placeholder="如：cms、erp、crm" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">应用类型</label><div class="layui-input-block"><input type="number" name="app_type" value="1" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">回调地址</label><div class="layui-input-block"><input type="text" name="redirect_uris" placeholder="多个地址用逗号分隔" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Scope</label><div class="layui-input-block"><input type="text" name="scope" placeholder="如：openid profile email" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Access Token TTL</label><div class="layui-input-inline" style="width:120px;"><input type="number" name="access_token_ttl" value="3600" class="layui-input" autocomplete="off"></div><div class="layui-form-mid layui-word-aux">秒</div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">Refresh Token TTL</label><div class="layui-input-inline" style="width:120px;"><input type="number" name="refresh_token_ttl" value="604800" class="layui-input" autocomplete="off"></div><div class="layui-form-mid layui-word-aux">秒</div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">描述</label><div class="layui-input-block"><textarea name="description" placeholder="应用描述" class="layui-textarea" style="height:60px;"></textarea></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveApp" lay-submit lay-filter="btnSaveApp">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                if (data) {
                    var redirectU = data.redirect_uris;
                    if (typeof redirectU === 'object' && redirectU !== null) {
                        redirectU = redirectU.join(',');
                    }
                    form.val('appForm', {
                        app_name: data.app_name,
                        app_code: data.app_code,
                        app_type: data.app_type,
                        redirect_uris: redirectU || '',
                        scope: data.scope,
                        access_token_ttl: data.access_token_ttl,
                        refresh_token_ttl: data.refresh_token_ttl,
                        description: data.description
                    });
                    layero.find('input[name="app_code"]').prop('disabled', true);
                }
                form.render();
                form.on('submit(btnSaveApp)', function(formData) {
                    var editId = data ? data.id : null;
                    var url = editId ? '/api/admin/unilogin/apps/' + editId : '/api/admin/unilogin/apps';
                    var method = editId ? 'PUT' : 'POST';
                    var postData = formData.field;
                    if (postData.redirect_uris) {
                        postData.redirect_uris = postData.redirect_uris.split(',').map(function(s){ return s.trim(); }).filter(Boolean);
                    }
                    $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(postData),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.closeAll(); table.reload('app-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }

    function openReviewForm(data) {
        layer.open({
            type: 1,
            title: '审核应用：' + data.app_name,
            area: ['450px', '300px'],
            content: '<div style="padding:20px;">'
                + '<div style="margin-bottom:15px;"><strong>应用：</strong>' + data.app_name + ' (' + data.app_code + ')</div>'
                + '<div class="layui-form-item"><label class="layui-form-label">审核备注</label><div class="layui-input-block"><textarea id="reviewNote" placeholder="驳回时请填写原因" class="layui-textarea" style="height:80px;"></textarea></div></div>'
                + '<div style="text-align:center;margin-top:15px;">'
                + '<button class="layui-btn" id="btnApprove">通过</button> '
                + '<button class="layui-btn layui-btn-danger" id="btnReject">驳回</button>'
                + '</div></div>',
            success: function(layero) {
                layero.find('#btnApprove').on('click', function() {
                    $.ajax({ url:'/api/admin/unilogin/apps/' + data.id + '/status', type:'PUT', contentType:'application/json', data:JSON.stringify({status:1}),
                        success: function(res) { if(res.code===0){layer.msg('审核通过',{icon:1},function(){layer.closeAll();table.reload('app-table');});}else{layer.msg(res.message,{icon:2});} }
                    });
                });
                layero.find('#btnReject').on('click', function() {
                    var note = layero.find('#reviewNote').val();
                    if(!note){layer.msg('请填写驳回原因',{icon:2});return;}
                    $.ajax({ url:'/api/admin/unilogin/apps/' + data.id + '/status', type:'PUT', contentType:'application/json', data:JSON.stringify({status:3,reject_reason:note}),
                        success: function(res) { if(res.code===0){layer.msg('已驳回',{icon:1},function(){layer.closeAll();table.reload('app-table');});}else{layer.msg(res.message,{icon:2});} }
                    });
                });
            }
        });
    }
});
</script>
</body>
</html>
