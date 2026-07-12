<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>开发者管理</title>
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
            <div style="display:flex;gap:10px;margin-bottom:15px;align-items:center;">
                <input type="text" id="searchKeyword" class="layui-input" placeholder="搜索用户名/邮箱/公司" style="width:250px;">
                <select id="searchStatus" class="layui-select" style="width:120px;">
                    <option value="">全部状态</option>
                    <option value="1">正常</option>
                    <option value="0">禁用</option>
                </select>
                <button class="layui-btn layui-btn-sm" id="btnSearch"><i class="fa fa-search"></i> 搜索</button>
            </div>
            <table id="developer-table" lay-filter="developer-table"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    function getSearchParams() {
        var params = {};
        var keyword = $('#searchKeyword').val().trim();
        var status = $('#searchStatus').val();
        if (keyword) params.keyword = keyword;
        if (status !== '') params.status = status;
        return params;
    }

    table.render({
        elem: '#developer-table',
        url: '/admin/appstore/api/developers',
        page: true,
        limit: 15,
        cols: [[
            { title: 'ID', field: 'id', width: 60, align: 'center' },
            { title: '用户名', field: 'username', width: 120 },
            { title: '邮箱', field: 'email', width: 180 },
            { title: '真实姓名', field: 'real_name', width: 100 },
            { title: '公司', field: 'company', minWidth: 140 },
            { title: '应用数', field: 'apps_count', width: 80, align: 'center' },
            { title: '状态', field: 'status', width: 80, align: 'center', templet: function(d) {
                return d.status == 1 ? '<span class="layui-badge layui-bg-green">正常</span>' : '<span class="layui-badge layui-bg-gray">禁用</span>';
            }},
            { title: '注册时间', field: 'create_time', width: 170 },
            { title: '最后登录', field: 'last_login_time', width: 170 },
            { title: '操作', width: 280, align: 'center', fixed: 'right', templet: function(d) {
                var toggleClass = d.status == 1 ? 'layui-btn-warm' : '';
                var toggleText = d.status == 1 ? '禁用' : '启用';
                return '<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="view">查看</a>'
                    + '<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>'
                    + '<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="resetPwd">重置密码</a>'
                    + '<a class="layui-btn layui-btn-xs ' + toggleClass + '" lay-event="toggle">' + toggleText + '</a>'
                    + '<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>';
            }}
        ]],
        parseData: function(res) {
            var data = res.data || {};
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: data.pagination ? data.pagination.total : (Array.isArray(data) ? data.length : 0),
                data: data.items || (Array.isArray(data) ? data : [])
            };
        },
        where: getSearchParams()
    });

    $('#btnSearch').on('click', function() {
        table.reload('developer-table', { page: { curr: 1 }, where: getSearchParams() });
    });

    $('#searchKeyword').on('keydown', function(e) {
        if (e.keyCode === 13) {
            table.reload('developer-table', { page: { curr: 1 }, where: getSearchParams() });
        }
    });

    function openFinanceLayer(data) {
        layer.open({
            type: 1,
            title: '开发者资金信息 - ' + data.username,
            area: ['900px', '600px'],
            content: '<div style="padding:15px;">'
                + '<div id="financeSummary" style="display:flex;gap:12px;margin-bottom:15px;"></div>'
                + '<div id="financeAccount" style="margin-bottom:15px;"></div>'
                + '<div class="layui-tab layui-tab-brief" lay-filter="financeTab">'
                + '<ul class="layui-tab-title"><li class="layui-this">收入流水</li><li>提现记录</li></ul>'
                + '<div class="layui-tab-content">'
                + '<div class="layui-tab-item layui-show"><table id="financeEarningsTable" lay-filter="financeEarningsTable"></table></div>'
                + '<div class="layui-tab-item"><table id="financeWithdrawalsTable" lay-filter="financeWithdrawalsTable"></table></div>'
                + '</div></div></div>',
            success: function(layero) {
                var devId = data.id;
                $.get('/admin/appstore/api/developers/' + devId + '/finance', function(res) {
                    if (res.code !== 0 || !res.data) { layer.msg('加载失败', {icon:2}); return; }
                    var d = res.data;
                    var f = d.finance || {};
                    var accTypeMap = {'bank':'银行卡','alipay':'支付宝','wechat':'微信'};
                    var html = ''
                        + '<div style="flex:1;background:#f6ffed;border:1px solid #b7eb8f;border-radius:6px;padding:12px;text-align:center;">'
                        + '<div style="font-size:12px;color:#999;">可用余额</div><div style="font-size:22px;font-weight:600;color:#52c41a;">¥' + parseFloat(f.balance||0).toFixed(2) + '</div></div>'
                        + '<div style="flex:1;background:#e6f7ff;border:1px solid #91d5ff;border-radius:6px;padding:12px;text-align:center;">'
                        + '<div style="font-size:12px;color:#999;">累计收入</div><div style="font-size:22px;font-weight:600;color:#1890ff;">¥' + parseFloat(f.total_earnings||0).toFixed(2) + '</div></div>'
                        + '<div style="flex:1;background:#fff7e6;border:1px solid #ffd591;border-radius:6px;padding:12px;text-align:center;">'
                        + '<div style="font-size:12px;color:#999;">累计提现</div><div style="font-size:22px;font-weight:600;color:#fa8c16;">¥' + parseFloat(f.total_withdrawn||0).toFixed(2) + '</div></div>'
                        + '<div style="flex:1;background:#fff1f0;border:1px solid #ffa39e;border-radius:6px;padding:12px;text-align:center;">'
                        + '<div style="font-size:12px;color:#999;">冻结金额</div><div style="font-size:22px;font-weight:600;color:#f5222d;">¥' + parseFloat(f.frozen||0).toFixed(2) + '</div></div>';
                    layero.find('#financeSummary').html(html);

                    var dev = d.developer || {};
                    var accHtml = '';
                    if (dev.withdraw_account_type) {
                        accHtml = '<div style="background:#fafafa;border:1px solid #e8e8e8;border-radius:6px;padding:12px;font-size:13px;">'
                            + '<strong>提现账户：</strong>' + (accTypeMap[dev.withdraw_account_type]||dev.withdraw_account_type)
                            + ' | <strong>收款人：</strong>' + (dev.withdraw_account_name||'-')
                            + ' | <strong>账号：</strong>' + (dev.withdraw_account_no||'-');
                        if (dev.withdraw_bank_name) { accHtml += ' | <strong>银行：</strong>' + dev.withdraw_bank_name; }
                        accHtml += '</div>';
                    } else {
                        accHtml = '<div style="background:#fff7e6;border:1px solid #ffd591;border-radius:6px;padding:12px;font-size:13px;color:#fa8c16;">未设置提现账户</div>';
                    }
                    layero.find('#financeAccount').html(accHtml);
                });

                table.render({
                    elem: '#financeEarningsTable',
                    url: '/admin/appstore/api/developers/' + devId + '/earnings',
                    page: true,
                    limit: 10,
                    cols: [[
                        {field: 'app_name', title: '应用', width: 140},
                        {field: 'total_amount', title: '订单金额', width: 100, templet: function(d){ return '¥' + parseFloat(d.total_amount||0).toFixed(2); }},
                        {field: 'platform_rate', title: '平台比例', width: 80, templet: function(d){ return d.platform_rate + '%'; }},
                        {field: 'platform_fee', title: '平台分成', width: 100, templet: function(d){ return '¥' + parseFloat(d.platform_fee||0).toFixed(2); }},
                        {field: 'developer_income', title: '开发者收入', width: 100, templet: function(d){ return '¥' + parseFloat(d.developer_income||0).toFixed(2); }},
                        {field: 'create_time', title: '时间', width: 150}
                    ]],
                    parseData: function(res) {
                        if (res.code !== 0) return {code:1, msg:res.message, count:0, data:[]};
                        return { code:0, msg:'', count:res.data.pagination.total, data:res.data.items };
                    }
                });

                table.render({
                    elem: '#financeWithdrawalsTable',
                    url: '/admin/appstore/api/developers/' + devId + '/withdrawals',
                    page: true,
                    limit: 10,
                    cols: [[
                        {field: 'amount', title: '提现金额', width: 110, templet: function(d){ return '¥' + parseFloat(d.amount||0).toFixed(2); }},
                        {field: 'account_type', title: '收款方式', width: 90, templet: function(d){ var m={'bank':'银行卡','alipay':'支付宝','wechat':'微信'}; return m[d.account_type]||d.account_type; }},
                        {field: 'status', title: '状态', width: 80, templet: function(d){ var s=['待审核','已通过','已拒绝','已转账']; var c=['layui-bg-blue','layui-bg-green','layui-bg-red','layui-bg-green']; return '<span class="layui-badge '+c[d.status]+'">'+s[d.status]+'</span>'; }},
                        {field: 'review_remark', title: '备注', minWidth: 120},
                        {field: 'create_time', title: '申请时间', width: 150}
                    ]],
                    parseData: function(res) {
                        if (res.code !== 0) return {code:1, msg:res.message, count:0, data:[]};
                        return { code:0, msg:'', count:res.data.pagination.total, data:res.data.items };
                    }
                });
            }
        });
    }

    function openEditForm(data) {
        layer.open({
            type: 1,
            title: '编辑开发者 - ' + data.username,
            area: ['450px', '380px'],
            content: '<div style="padding:10px;">'
                + '<form class="layui-form" lay-filter="devForm">'
                + '<div class="layui-form-item"><label class="layui-form-label">用户名</label><div class="layui-input-block"><input type="text" value="' + data.username + '" class="layui-input layui-disabled" disabled></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">邮箱</label><div class="layui-input-block"><input type="text" value="' + data.email + '" class="layui-input layui-disabled" disabled></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">真实姓名</label><div class="layui-input-block"><input type="text" name="real_name" placeholder="请输入真实姓名" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">手机号</label><div class="layui-input-block"><input type="text" name="phone" placeholder="请输入手机号" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">公司名</label><div class="layui-input-block"><input type="text" name="company" placeholder="请输入公司名称" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveDev" lay-submit lay-filter="btnSaveDev">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                form.val('devForm', { real_name: data.real_name || '', phone: data.phone || '', company: data.company || '' });
                form.render();
                form.on('submit(btnSaveDev)', function(formData) {
                    $.ajax({
                        url: '/admin/appstore/api/developers/' + data.id,
                        type: 'PUT',
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('保存成功', {icon:1}, function(){ layer.closeAll(); table.reload('developer-table'); });
                            } else {
                                layer.msg(res.message, {icon:2});
                            }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }

    table.on('tool(developer-table)', function(obj) {
        var data = obj.data;
        if (obj.event === 'view') {
            openFinanceLayer(data);
        } else if (obj.event === 'edit') {
            openEditForm(data);
        } else if (obj.event === 'resetPwd') {
            layer.open({
                type: 1,
                title: '重置密码 - ' + data.username,
                area: ['420px', '260px'],
                content: '<div style="padding:20px;">'
                    + '<form class="layui-form" lay-filter="resetPwdForm">'
                    + '<div class="layui-form-item"><label class="layui-form-label">新密码</label><div class="layui-input-block"><input type="password" name="new_password" id="resetNewPwd" lay-verify="required" lay-reqtext="请输入新密码" placeholder="至少6位" class="layui-input" autocomplete="off"></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">确认密码</label><div class="layui-input-block"><input type="password" name="new_password_confirmation" lay-verify="required" lay-reqtext="请再次输入新密码" placeholder="请再次输入新密码" class="layui-input" autocomplete="off"></div></div>'
                    + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button type="button" class="layui-btn" id="btnResetPwd" lay-submit lay-filter="btnResetPwd">确认重置</button></div>'
                    + '</form></div>',
                success: function(layero) {
                    form.render();
                    form.on('submit(btnResetPwd)', function(formData) {
                        var fd = formData.field;
                        if (fd.new_password !== fd.new_password_confirmation) {
                            layer.msg('两次输入的密码不一致', {icon:2});
                            return false;
                        }
                        if (fd.new_password.length < 6) {
                            layer.msg('密码至少6位', {icon:2});
                            return false;
                        }
                        $.ajax({
                            url: '/admin/appstore/api/developers/' + data.id + '/reset-password',
                            type: 'PUT',
                            contentType: 'application/json',
                            data: JSON.stringify({ new_password: fd.new_password }),
                            success: function(res) {
                                if (res.code === 0) {
                                    layer.msg('密码重置成功', {icon:1}, function(){ layer.closeAll(); });
                                } else {
                                    layer.msg(res.message, {icon:2});
                                }
                            },
                            error: function() { layer.msg('请求失败', {icon:2}); }
                        });
                        return false;
                    });
                }
            });
        } else if (obj.event === 'toggle') {
            var newStatus = data.status === 1 ? 0 : 1;
            var label = newStatus === 1 ? '启用' : '禁用';
            layer.confirm('确定要' + label + '开发者「' + data.username + '」吗？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/admin/appstore/api/developers/' + data.id,
                    type: 'PUT',
                    contentType: 'application/json',
                    data: JSON.stringify({ status: newStatus }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(label + '成功', {icon:1}, function(){ table.reload('developer-table'); });
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除开发者「' + data.username + '」？此操作不可恢复！', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/admin/appstore/api/developers/' + data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', {icon:1}, function(){ table.reload('developer-table'); });
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
