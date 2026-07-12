<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的应用</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .dev-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 25px; background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .dev-header .dev-info { display: flex; align-items: center; gap: 12px; }
        .dev-header .dev-avatar { width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 20px; }
        .dev-header .dev-name { font-size: 16px; font-weight: 600; color: #333; }
        .dev-header .dev-email { font-size: 12px; color: #999; margin-top: 2px; }
        .dev-nav { display: flex; gap: 0; background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; overflow: hidden; }
        .dev-nav a { display: flex; align-items: center; gap: 6px; padding: 12px 24px; font-size: 14px; color: #666; text-decoration: none; transition: all 0.2s; border-bottom: 2px solid transparent; }
        .dev-nav a:hover { color: #667eea; background: #f8f8ff; }
        .dev-nav a.active { color: #667eea; font-weight: 600; border-bottom-color: #667eea; background: #f0f0ff; }
        .dev-nav a i { font-size: 16px; }
        .app-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px; }
        .app-card { background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); padding: 20px; transition: box-shadow 0.2s; }
        .app-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
        .app-card .app-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .app-card .app-name { font-size: 16px; font-weight: 600; color: #333; }
        .app-card .app-id { font-size: 12px; color: #999; margin-top: 2px; }
        .app-card .app-meta { display: flex; gap: 16px; font-size: 13px; color: #666; margin-bottom: 10px; }
        .app-card .app-meta span i { margin-right: 4px; }
        .app-card .reject-reason { background: #fff3f3; border: 1px solid #ffccc7; border-radius: 4px; padding: 8px 12px; font-size: 12px; color: #cf1322; margin-bottom: 10px; line-height: 1.6; }
        .app-card .app-actions { display: flex; gap: 8px; margin-top: 12px; padding-top: 12px; border-top: 1px solid #f0f0f0; }
        .status-badge { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 12px; font-weight: 500; }
        .status-pending { background: #e6f7ff; color: #1890ff; }
    .status-approved { background: #f6ffed; color: #52c41a; }
    .status-rejected { background: #fff3f3; color: #cf1322; }
    .status-online { background: #f6ffed; color: #4caf50; }
    .status-offline { background: #fff3e0; color: #ff9800; }
        .empty-state { text-align: center; padding: 80px 20px; color: #999; }
        .empty-state i { font-size: 48px; color: #d9d9d9; margin-bottom: 16px; display: block; }
        .empty-state p { font-size: 14px; margin-bottom: 20px; }
        .dev-avatar { cursor: pointer; position: relative; }
        .dev-avatar:hover { opacity: 0.85; }
        .dev-dropdown { display:none; position:absolute; top:55px; left:0; background:#fff; border-radius:6px; box-shadow:0 4px 16px rgba(0,0,0,0.15); min-width:140px; z-index:100; overflow:hidden; }
        .dev-dropdown.show { display:block; }
        .dev-dropdown a { display:flex; align-items:center; gap:8px; padding:10px 16px; font-size:13px; color:#333; text-decoration:none; transition:background 0.15s; }
        .dev-dropdown a:hover { background:#f5f5f5; color:#667eea; }
        .app-icon { width:48px;height:48px;border-radius:8px;object-fit:cover;border:1px solid #f0f0f0;flex-shrink:0;background:#fafafa;display:flex;align-items:center;justify-content:center;overflow:hidden;}
        .app-icon img { width:100%;height:100%;object-fit:cover; }
        .app-icon .app-icon-placeholder { font-size:20px;color:#d9d9d9; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="dev-header">
        <div class="dev-info">
            <div class="dev-avatar" id="devAvatar"><i class="fa fa-user"></i>
                <div class="dev-dropdown" id="devDropdown">
                    <a href="javascript:;" id="btnEditProfile"><i class="fa fa-edit"></i> 编辑资料</a>
                    <a href="javascript:;" id="btnChangePwd"><i class="fa fa-key"></i> 修改密码</a>
                    <a href="javascript:;" id="btnLogout"><i class="fa fa-sign-out"></i> 注销登录</a>
                </div>
            </div>
            <div>
                <div class="dev-name" id="devName">--</div>
                <div class="dev-email" id="devEmail">--</div>
            </div>
        </div>
        <button class="layui-btn" id="btnSubmitApp"><i class="fa fa-plus"></i> 提交新应用</button>
    </div>
    <div class="dev-nav">
        <a href="/market/developer/apps" class="active"><i class="fa fa-th-large"></i> 我的应用</a>
        <a href="/market/developer/earnings"><i class="fa fa-line-chart"></i> 收入明细</a>
        <a href="/market/developer/withdrawals"><i class="fa fa-money"></i> 提现管理</a>
        <a href="/market/developer/withdrawal-account"><i class="fa fa-credit-card"></i> 提现账户</a>
    </div>
    <div id="appList" class="app-grid"></div>
    <div id="emptyState" class="empty-state" style="display:none;">
        <i class="fa fa-inbox"></i>
        <p>暂无应用，快去提交您的第一个应用吧</p>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    $('#btnSubmitApp').on('click', function(){
        window.location.href = '/market/developer/submit';
    });

    function renderApps(items){
        if(!items || items.length === 0){
            $('#appList').hide();
            $('#emptyState').show();
            return;
        }
        $('#emptyState').hide();
        $('#appList').show();
        var html = '';
        items.forEach(function(app){
            var statusClass = 'status-pending';
            var statusText = '待审核';
            if(app.review_status === 'approved'){
                statusClass = 'status-approved';
                statusText = '已通过';
            } else if(app.review_status === 'rejected'){
                statusClass = 'status-rejected';
                statusText = '已拒绝';
            }

            var shelfClass = 'status-online';
            var shelfText = '上架中';
            if(app.status == 0 && app.review_status === 'approved'){
                shelfClass = 'status-offline';
                shelfText = '已下架';
            } else if(app.review_status !== 'approved'){
                shelfClass = '';
                shelfText = '';
            }

            html += '<div class="app-card">';
            html += '  <div class="app-top" style="align-items:center;">';
            html += '    <div class="app-icon">' + (app.icon ? '<img src="'+escapeHtml(resolveIconUrl(app.icon))+'" alt="'+escapeHtml(app.name||'')+'">' : '<i class="fa fa-cube app-icon-placeholder"></i>') + '</div>';
            html += '    <div style="flex:1;min-width:0;margin-left:4px; "><div class="app-name">' + escapeHtml(app.name || '') + '</div><div class="app-id">ID: ' + escapeHtml(app.app_id || '') + '</div></div>';
            html += '    <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;">';
            html += '    <span class="status-badge ' + statusClass + '">' + statusText + '</span>';
            if(shelfText){
                html += '    <span class="status-badge ' + shelfClass + '">' + shelfText + '</span>';
            }
            html += '    </div>';
            html += '  </div>';
            html += '  <div class="app-meta">';
            html += '    <span><i class="fa fa-code-fork"></i>' + escapeHtml(app.latest_version || '-') + '</span>';
            html += '    <span><i class="fa fa-clock-o"></i>' + escapeHtml(app.create_time || '-') + '</span>';
            html += '  </div>';
            if(app.review_status === 'rejected' && app.reject_reason){
                html += '  <div class="reject-reason"><i class="fa fa-exclamation-circle"></i> 拒绝原因：' + escapeHtml(app.reject_reason) + '</div>';
            }
            html += '  <div class="app-actions">';
            if(app.review_status === 'rejected'){
                html += '    <button class="layui-btn layui-btn-xs layui-btn-normal btn-resubmit" data-app-id="' + escapeHtml(app.app_id) + '"><i class="fa fa-refresh"></i> 重新提交</button>';
            }
            if(app.review_status === 'approved'){
                html += '    <button class="layui-btn layui-btn-xs layui-btn-warm btn-versions" data-app-id="' + escapeHtml(app.app_id) + '" data-app-name="' + escapeHtml(app.name || '') + '"><i class="fa fa-code-fork"></i> 版本管理</button>';
                html += '    <button class="layui-btn layui-btn-xs layui-btn-normal btn-edit" data-app-id="' + escapeHtml(app.app_id) + '" data-app-name="' + escapeHtml(app.name || '') + '"><i class="fa fa-edit"></i> 编辑</button>';
                if(app.status == 1){
                    html += '    <button class="layui-btn layui-btn-xs layui-btn-danger btn-offline" data-app-id="' + escapeHtml(app.app_id) + '" data-app-name="' + escapeHtml(app.name || '') + '"><i class="fa fa-arrow-down"></i> 下架</button>';
                } else {
                    html += '    <button class="layui-btn layui-btn-xs layui-btn-normal btn-online" data-app-id="' + escapeHtml(app.app_id) + '" data-app-name="' + escapeHtml(app.name || '') + '"><i class="fa fa-arrow-up"></i> 上架</button>';
                }
            }
            html += '  </div>';
            html += '</div>';
        });
        $('#appList').html(html);
    }

    function escapeHtml(str){
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    function resolveIconUrl(url) {
        if (!url) return '';
        if (/^https?:\/\//i.test(url)) return url;
        return '//v5.cmspro.cn' + (url.charAt(0) === '/' ? url : '/' + url);
    }

    $(document).on('click', '.btn-resubmit', function(){
        var appId = $(this).data('app-id');
        window.location.href = '/market/developer/submit?app_id=' + appId;
    });

    $(document).on('click', '#devAvatar', function(e){
        e.stopPropagation();
        $('#devDropdown').toggleClass('show');
    });

    $(document).on('click', function(){
        $('#devDropdown').removeClass('show');
    });

    $(document).on('click', '#btnChangePwd', function(e){
        e.stopPropagation();
        $('#devDropdown').removeClass('show');
        layer.open({
            type: 1,
            title: '修改密码',
            area: ['420px', '300px'],
            content: '<div style="padding:20px;">'
                + '<form class="layui-form" lay-filter="pwdForm">'
                + '<div class="layui-form-item"><label class="layui-form-label">当前密码</label><div class="layui-input-block"><input type="password" name="old_password" lay-verify="required" lay-reqtext="请输入当前密码" placeholder="请输入当前密码" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">新密码</label><div class="layui-input-block"><input type="password" name="new_password" id="newPwd" lay-verify="required" lay-reqtext="请输入新密码" placeholder="至少6位" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">确认新密码</label><div class="layui-input-block"><input type="password" name="new_password_confirmation" lay-verify="required" lay-reqtext="请再次输入新密码" placeholder="请再次输入新密码" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button type="button" class="layui-btn" id="btnSavePwd" lay-submit lay-filter="btnSavePwd">确认修改</button></div>'
                + '</form></div>',
            success: function(layero) {
                layui.form.render();
                layui.form.on('submit(btnSavePwd)', function(data){
                    var fd = data.field;
                    if(fd.new_password !== fd.new_password_confirmation){
                        layer.msg('两次输入的新密码不一致', {icon:2});
                        return false;
                    }
                    if(fd.new_password.length < 6){
                        layer.msg('新密码至少6位', {icon:2});
                        return false;
                    }
                    $.ajax({ url:'/market/developer/api/change-password', type:'POST', contentType:'application/json', data:JSON.stringify({old_password:fd.old_password, new_password:fd.new_password}),
                        success: function(res) {
                            if(res.code === 0){ layer.msg('密码修改成功',{icon:1},function(){layer.closeAll();}); }
                            else{ layer.msg(res.message,{icon:2}); }
                        },
                        error: function(){ layer.msg('请求失败',{icon:2}); }
                    });
                    return false;
                });
            }
        });
    });

    $(document).on('click', '#btnLogout', function(e){
        e.stopPropagation();
        $('#devDropdown').removeClass('show');
        layer.confirm('确定要注销登录吗？', {icon:3}, function(idx){
            layer.close(idx);
            $.post('/market/developer/logout', {_token: '{{ csrf_token() }}'}, function(res){
                window.location.href = '/market/developer/login';
            }).fail(function(){ layer.msg('请求失败',{icon:2}); });
        });
    });

    $(document).on('click', '.btn-versions', function(){
        var appId = $(this).data('app-id');
        var appName = $(this).data('app-name');
        layer.open({ type:2, title:'版本管理：'+appName, shade:0.3, area:['90%','85%'], content:'/market/developer/versions/'+appId });
    });

    $(document).on('click', '.btn-edit', function(){
        var appId = $(this).data('app-id');
        var appName = $(this).data('app-name');
        layer.open({ type:2, title:'编辑应用：'+appName, shade:0.3, area:['600px','550px'], content:'/market/developer/apps/form?app_id='+appId });
    });

    $(document).on('click', '.btn-offline', function(){
        var appId = $(this).data('app-id');
        var appName = $(this).data('app-name');
        layer.confirm('确定要下架「' + appName + '」吗？下架后用户将无法下载该应用。', {icon:3}, function(idx){
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/market/developer/api/apps/' + appId + '/offline',
                type: 'PUT',
                dataType: 'json',
                success: function(res){
                    layer.close(loadIdx);
                    if(res.code === 0){
                        layer.msg('已下架', {icon:1});
                        loadApps();
                    } else {
                        layer.msg(res.message || '操作失败', {icon:2});
                    }
                },
                error: function(){
                    layer.close(loadIdx);
                    layer.msg('请求失败', {icon:2});
                }
            });
        });
    });

    $(document).on('click', '.btn-online', function(){
        var appId = $(this).data('app-id');
        var appName = $(this).data('app-name');
        layer.confirm('确定要上架「' + appName + '」吗？上架后用户即可下载该应用。', {icon:3}, function(idx){
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/market/developer/api/apps/' + appId + '/online',
                type: 'PUT',
                dataType: 'json',
                success: function(res){
                    layer.close(loadIdx);
                    if(res.code === 0){
                        layer.msg('已上架', {icon:1});
                        loadApps();
                    } else {
                        layer.msg(res.message || '操作失败', {icon:2});
                    }
                },
                error: function(){
                    layer.close(loadIdx);
                    layer.msg('请求失败', {icon:2});
                }
            });
        });
    });

    var currentDev = null;

    function loadApps(){
        var loadIdx = layer.load();
        $.ajax({
            url: '/market/developer/api/apps',
            type: 'GET',
            dataType: 'json',
            success: function(res){
                layer.close(loadIdx);
                if(res.code === 0){
                    currentDev = res.data && res.data.developer ? res.data.developer : null;
                    if(currentDev){
                        $('#devName').text(currentDev.username || '--');
                        $('#devEmail').text(currentDev.email || '--');
                        renderDevAvatar(currentDev.avatar);
                    }
                    renderApps(res.data && res.data.items ? res.data.items : []);
                } else {
                    layer.msg(res.message || '加载失败', {icon:2});
                }
            },
            error: function(xhr){
                layer.close(loadIdx);
                if(xhr.status === 401){
                    layer.msg('请先登录', {icon:2}, function(){
                        window.location.href = '/market/developer/login';
                    });
                } else {
                    layer.msg('请求失败', {icon:2});
                }
            }
        });
    }

    function renderDevAvatar(avatarUrl){
        var $avatar = $('#devAvatar');
        if(avatarUrl){
            $avatar.html('<img src="'+avatarUrl+'" alt="avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">'
                + '<div class="dev-dropdown" id="devDropdown">'
                + '<a href="javascript:;" id="btnEditProfile"><i class="fa fa-edit"></i> 编辑资料</a>'
                + '<a href="javascript:;" id="btnChangePwd"><i class="fa fa-key"></i> 修改密码</a>'
                + '<a href="javascript:;" id="btnLogout"><i class="fa fa-sign-out"></i> 注销登录</a>'
                + '</div>');
            $avatar.css('background', 'none');
        } else {
            $avatar.html('<i class="fa fa-user"></i>'
                + '<div class="dev-dropdown" id="devDropdown">'
                + '<a href="javascript:;" id="btnEditProfile"><i class="fa fa-edit"></i> 编辑资料</a>'
                + '<a href="javascript:;" id="btnChangePwd"><i class="fa fa-key"></i> 修改密码</a>'
                + '<a href="javascript:;" id="btnLogout"><i class="fa fa-sign-out"></i> 注销登录</a>'
                + '</div>');
            $avatar.css('background', '');
        }
    }

    $(document).on('click', '#btnEditProfile', function(e){
        e.stopPropagation();
        $('#devDropdown').removeClass('show');
        if(!currentDev){ layer.msg('开发者信息未加载',{icon:2}); return; }
        layer.open({
            type: 1,
            title: '编辑资料',
            area: ['480px', '380px'],
            content: '<div style="padding:20px;">'
                + '<form class="layui-form" lay-filter="profileForm">'
                + '<div class="layui-form-item"><label class="layui-form-label">公司名</label><div class="layui-input-block"><input type="text" name="company" value="'+escapeHtml(currentDev.company||'')+'" placeholder="请输入公司名称" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">公司网址</label><div class="layui-input-block"><input type="text" name="url" value="'+escapeHtml(currentDev.url||'')+'" placeholder="如 https://example.com" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">头像</label><div class="layui-input-block">'
                + '<div style="display:flex;align-items:center;gap:12px;">'
                + '<div style="width:64px;height:64px;border:1px dashed #d9d9d9;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;overflow:hidden;background:#fafafa;flex-shrink:0;" id="profileAvatarBox">'
                + (currentDev.avatar ? '<img src="'+currentDev.avatar+'" alt="" id="profileAvatarImg" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">' : '<i class="fa fa-user" id="profileAvatarPlaceholder" style="font-size:20px;color:#c0c0c0;"></i>')
                + '<input type="file" accept="image/*" id="profileAvatarInput" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;display:none;">'
                + '</div>'
                + '<div style="flex:1;font-size:12px;color:#999;">点击上传头像，支持 jpg/png/gif/webp</div>'
                + '</div></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button type="button" class="layui-btn" id="btnSaveProfile">保存修改</button></div>'
                + '</form></div>',
            success: function(layero) {
                var profileAvatarUrl = currentDev.avatar || '';
                var $pBox = layero.find('#profileAvatarBox');
                var $pInput = layero.find('#profileAvatarInput');

                $pBox.on('click', function(ev){
                    if($(ev.target).is('#profileAvatarInput')) return;
                    $pInput.trigger('click');
                });

                $pInput.on('change', function(){
                    var file = this.files[0];
                    if(!file) return;
                    var validExts = ['jpg','jpeg','png','gif','webp'];
                    var ext = file.name.split('.').pop().toLowerCase();
                    if(validExts.indexOf(ext) === -1){ layer.msg('不支持的图片格式',{icon:5}); this.value=''; return; }
                    if(file.size > 5120*1024){ layer.msg('图片不能超过 5MB',{icon:5}); this.value=''; return; }

                    var fd = new FormData();
                    fd.append('files[]', file);
                    fd.append('_token', '{{ csrf_token() }}');
                    var lIdx = layer.load(1, {shade:[0.1,'#fff']});
                    $.ajax({
                        url: '/market/developer/api/upload-avatar',
                        type: 'POST', data: fd, processData: false, contentType: false,
                        success: function(r){
                            layer.close(lIdx);
                            if(r.code === 0 && r.data.success && r.data.success.length > 0){
                                profileAvatarUrl = r.data.success[0].url;
                                $pBox.html('<img src="'+profileAvatarUrl+'" alt="" id="profileAvatarImg" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">'
                                    + '<input type="file" accept="image/*" id="profileAvatarInput" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;display:none;">');
                                layer.msg('上传成功',{icon:1});
                            } else { layer.msg(r.message||'上传失败',{icon:2}); }
                        },
                        error: function(){ layer.close(lIdx); layer.msg('上传请求失败',{icon:2}); }
                    });
                    this.value = '';
                });

                layero.find('#btnSaveProfile').on('click', function(){
                    var fd = layero.find('form[lay-filter="profileForm"]').serializeArray();
                    var postData = {};
                    for(var i=0;i<fd.length;i++){ postData[fd[i].name] = fd[i].value; }
                    if(profileAvatarUrl){ postData.avatar = profileAvatarUrl; }

                    var lIdx = layer.load();
                    $.ajax({
                        url: '/market/developer/api/profile',
                        type: 'PUT', contentType:'application/json', data: JSON.stringify(postData),
                        success: function(res){
                            layer.close(lIdx);
                            if(res.code === 0){
                                layer.msg('资料更新成功',{icon:1},function(){ layer.closeAll(); });
                                if(res.data){
                                    currentDev = res.data;
                                    renderDevAvatar(currentDev.avatar);
                                    $('#devName').text(currentDev.username || '--');
                                }
                            } else { layer.msg(res.message||'更新失败',{icon:2}); }
                        },
                        error: function(){ layer.close(lIdx); layer.msg('请求失败',{icon:2}); }
                    });
                });
            }
        });
    });

    loadApps();
});
</script>
</body>
</html>
