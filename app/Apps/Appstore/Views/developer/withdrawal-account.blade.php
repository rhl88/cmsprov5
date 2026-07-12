<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>提现账户设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <style>
    .dev-header { display: flex; justify-content: space-between; align-items: center; padding: 20px 25px; background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .dev-header .dev-info { display: flex; align-items: center; gap: 12px; }
    .dev-header .dev-avatar { width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 20px; cursor: pointer; position: relative; }
    .dev-header .dev-avatar:hover { opacity: 0.85; }
    .dev-header .dev-name { font-size: 16px; font-weight: 600; color: #333; }
    .dev-header .dev-email { font-size: 12px; color: #999; margin-top: 2px; }
    .dev-dropdown { display:none; position:absolute; top:55px; left:0; background:#fff; border-radius:6px; box-shadow:0 4px 16px rgba(0,0,0,0.15); min-width:140px; z-index:100; overflow:hidden; }
    .dev-dropdown.show { display:block; }
    .dev-dropdown a { display:flex; align-items:center; gap:8px; padding:10px 16px; font-size:13px; color:#333; text-decoration:none; transition:background 0.15s; }
    .dev-dropdown a:hover { background:#f5f5f5; color:#667eea; }
    .dev-nav { display: flex; gap: 0; background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 20px; overflow: hidden; }
    .dev-nav a { display: flex; align-items: center; gap: 6px; padding: 12px 24px; font-size: 14px; color: #666; text-decoration: none; transition: all 0.2s; border-bottom: 2px solid transparent; }
    .dev-nav a:hover { color: #667eea; background: #f8f8ff; }
    .dev-nav a.active { color: #667eea; font-weight: 600; border-bottom-color: #667eea; background: #f0f0ff; }
    .dev-nav a i { font-size: 16px; }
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
        <a href="/market/developer/apps"><i class="fa fa-th-large"></i> 我的应用</a>
        <a href="/market/developer/earnings"><i class="fa fa-line-chart"></i> 收入明细</a>
        <a href="/market/developer/withdrawals"><i class="fa fa-money"></i> 提现管理</a>
        <a href="/market/developer/withdrawal-account" class="active"><i class="fa fa-credit-card"></i> 提现账户</a>
    </div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px;">
            <form class="layui-form" lay-filter="accountForm">
                <div class="layui-form-item">
                    <label class="layui-form-label">收款方式</label>
                    <div class="layui-input-block">
                        <select name="withdraw_account_type" id="accountType" lay-filter="accountType">
                            <option value="">请选择</option>
                            <option value="alipay">支付宝</option>
                            <option value="wechat">微信</option>
                            <option value="bank">银行卡</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">收款人姓名</label>
                    <div class="layui-input-block"><input type="text" name="withdraw_account_name" class="layui-input" placeholder="请输入收款人真实姓名"></div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">收款账号</label>
                    <div class="layui-input-block"><input type="text" name="withdraw_account_no" class="layui-input" placeholder="支付宝账号/微信号/银行卡号"></div>
                </div>
                <div class="layui-form-item" id="bankNameGroup" style="display:none;">
                    <label class="layui-form-label">开户银行</label>
                    <div class="layui-input-block"><input type="text" name="withdraw_bank_name" class="layui-input" placeholder="如：中国工商银行"></div>
                </div>
                <div class="layui-form-item" id="bankBranchGroup" style="display:none;">
                    <label class="layui-form-label">开户支行</label>
                    <div class="layui-input-block"><input type="text" name="withdraw_bank_branch" class="layui-input" placeholder="选填"></div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button class="layui-btn" lay-submit lay-filter="submitAccount">保存</button>
                        <a href="/market/developer/withdrawals" class="layui-btn layui-btn-primary">返回</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function(){
    var form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var currentDev = null;

    function loadDevProfile(){
        $.get('/market/developer/api/profile', function(res){
            if(res.code === 0 && res.data){
                currentDev = res.data;
                $('#devName').text(currentDev.username || '--');
                $('#devEmail').text(currentDev.email || '--');
                renderDevAvatar(currentDev.avatar);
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

    function escapeHtml(str){
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    $('#btnSubmitApp').on('click', function(){
        window.location.href = '/market/developer/submit';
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
            type: 1, title: '修改密码', area: ['420px', '300px'],
            content: '<div style="padding:20px;">'
                + '<form class="layui-form" lay-filter="pwdForm">'
                + '<div class="layui-form-item"><label class="layui-form-label">当前密码</label><div class="layui-input-block"><input type="password" name="old_password" lay-verify="required" lay-reqtext="请输入当前密码" placeholder="请输入当前密码" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">新密码</label><div class="layui-input-block"><input type="password" name="new_password" lay-verify="required" lay-reqtext="请输入新密码" placeholder="至少6位" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">确认新密码</label><div class="layui-input-block"><input type="password" name="new_password_confirmation" lay-verify="required" lay-reqtext="请再次输入新密码" placeholder="请再次输入新密码" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button type="button" class="layui-btn" id="btnSavePwd" lay-submit lay-filter="btnSavePwd">确认修改</button></div>'
                + '</form></div>',
            success: function(layero) {
                layui.form.render();
                layui.form.on('submit(btnSavePwd)', function(data){
                    var fd = data.field;
                    if(fd.new_password !== fd.new_password_confirmation){ layer.msg('两次输入的新密码不一致',{icon:2}); return false; }
                    if(fd.new_password.length < 6){ layer.msg('新密码至少6位',{icon:2}); return false; }
                    $.ajax({ url:'/market/developer/api/change-password', type:'POST', contentType:'application/json', data:JSON.stringify({old_password:fd.old_password, new_password:fd.new_password}),
                        success: function(res){ if(res.code===0){ layer.msg('密码修改成功',{icon:1},function(){layer.closeAll();}); } else{ layer.msg(res.message,{icon:2}); } },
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

    $(document).on('click', '#btnEditProfile', function(e){
        e.stopPropagation();
        $('#devDropdown').removeClass('show');
        if(!currentDev){ layer.msg('开发者信息未加载',{icon:2}); return; }
        layer.open({
            type: 1, title: '编辑资料', area: ['480px', '380px'],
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
                $pBox.on('click', function(ev){ if($(ev.target).is('#profileAvatarInput')) return; $pInput.trigger('click'); });
                $pInput.on('change', function(){
                    var file = this.files[0]; if(!file) return;
                    var validExts = ['jpg','jpeg','png','gif','webp'];
                    var ext = file.name.split('.').pop().toLowerCase();
                    if(validExts.indexOf(ext)===-1){ layer.msg('不支持的图片格式',{icon:5}); this.value=''; return; }
                    if(file.size > 5120*1024){ layer.msg('图片不能超过 5MB',{icon:5}); this.value=''; return; }
                    var fd = new FormData(); fd.append('files[]', file); fd.append('_token', '{{ csrf_token() }}');
                    var lIdx = layer.load(1, {shade:[0.1,'#fff']});
                    $.ajax({ url:'/market/developer/api/upload-avatar', type:'POST', data:fd, processData:false, contentType:false,
                        success: function(r){ layer.close(lIdx); if(r.code===0 && r.data.success && r.data.success.length>0){ profileAvatarUrl=r.data.success[0].url; $pBox.html('<img src="'+profileAvatarUrl+'" alt="" id="profileAvatarImg" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"><input type="file" accept="image/*" id="profileAvatarInput" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;display:none;">'); layer.msg('上传成功',{icon:1}); } else { layer.msg(r.message||'上传失败',{icon:2}); } },
                        error: function(){ layer.close(lIdx); layer.msg('上传请求失败',{icon:2}); }
                    });
                    this.value = '';
                });
                layero.find('#btnSaveProfile').on('click', function(){
                    var fd = layero.find('form[lay-filter="profileForm"]').serializeArray();
                    var postData = {}; for(var i=0;i<fd.length;i++){ postData[fd[i].name]=fd[i].value; }
                    if(profileAvatarUrl){ postData.avatar = profileAvatarUrl; }
                    var lIdx = layer.load();
                    $.ajax({ url:'/market/developer/api/profile', type:'PUT', contentType:'application/json', data:JSON.stringify(postData),
                        success: function(res){ layer.close(lIdx); if(res.code===0){ layer.msg('资料更新成功',{icon:1},function(){ layer.closeAll(); }); if(res.data){ currentDev=res.data; renderDevAvatar(currentDev.avatar); $('#devName').text(currentDev.username||'--'); } } else { layer.msg(res.message||'更新失败',{icon:2}); } },
                        error: function(){ layer.close(lIdx); layer.msg('请求失败',{icon:2}); }
                    });
                });
            }
        });
    });

    loadDevProfile();

    $.get('/market/developer/api/withdrawal-account', function(res) {
        if (res.code === 0 && res.data) {
            var d = res.data;
            if (d.account_type) { $('[name="withdraw_account_type"]').val(d.account_type); }
            if (d.account_name) { $('[name="withdraw_account_name"]').val(d.account_name); }
            if (d.account_no) { $('[name="withdraw_account_no"]').val(d.account_no); }
            if (d.bank_name) { $('[name="withdraw_bank_name"]').val(d.bank_name); }
            if (d.bank_branch) { $('[name="withdraw_bank_branch"]').val(d.bank_branch); }
            if (d.account_type === 'bank') { $('#bankNameGroup,#bankBranchGroup').show(); }
            form.render('select');
        }
    });

    form.on('select(accountType)', function(data){
        if (data.value === 'bank') { $('#bankNameGroup,#bankBranchGroup').show(); }
        else { $('#bankNameGroup,#bankBranchGroup').hide(); }
    });

    form.on('submit(submitAccount)', function(data){
        $.ajax({ url: '/market/developer/api/withdrawal-account', type: 'PUT', data: data.field,
            success: function(res){ if(res.code===0){ layer.msg('保存成功',{icon:1}); } else { layer.msg(res.message,{icon:2}); } },
            error: function(){ layer.msg('保存失败',{icon:2}); }
        });
        return false;
    });
});
</script>
</body>
</html>
