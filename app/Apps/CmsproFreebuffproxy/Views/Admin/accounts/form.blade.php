<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@if(isset($account) && $account)编辑账号@else新增账号@endif</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { white-space: nowrap; }
    </style>
</head>
<body>
<form class="layui-form" lay-filter="accountForm">
    <input type="hidden" id="id" name="id" value="@if(isset($account) && $account){{ $account->id }}@endif">
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="layui-card-body layui-row">
                <div class="layui-col-md12">
                    <div class="layui-form-item">
                        <label class="layui-form-label">账号名称</label>
                        <div class="layui-input-block">
                            <input type="text" id="name" name="name" lay-verify="required" placeholder="仅作记录用，便于区分多个账号" autocomplete="off" class="layui-input" value="@if(isset($account) && $account){{ $account->name }}@endif">
                        </div>
                    </div>
                    <div class="layui-form-item layui-form-text">
                        <label class="layui-form-label">Token</label>
                        <div class="layui-input-block">
                            <textarea id="token" name="token" lay-verify="required" placeholder="请粘贴 Freebuff 云端 token（state.json 中 authSessions 的 token）" class="layui-textarea" rows="5">@if(isset($account) && $account){{ $account->token }}@endif</textarea>
                            <div style="margin-top:8px;color:#999;font-size:12px;line-height:1.6;">
                                Token 获取方式：打开 <code>C:\Users\你的用户名\.config\freebuff-desktop\state.json</code>，复制 <code>authSessions["https://www.codebuff.com"].token</code> 的值。
                            </div>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">用户ID</label>
                        <div class="layui-input-block">
                            <input type="text" id="user_id" name="user_id" placeholder="state.json 中 user.id（可选，用于 x-freebuff-acting-user-id）" autocomplete="off" class="layui-input" value="@if(isset($account) && $account){{ $account->user_id }}@endif">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-block">
                            <select name="status" id="status">
                                <option value="1" {{ ((isset($account) && $account && (int)$account->status === 1) || (!isset($account) || !$account)) ? 'selected' : '' }}>启用</option>
                                <option value="0" {{ (isset($account) && $account && (int)$account->status === 0) ? 'selected' : '' }}>禁用</option>
                                <option value="3" {{ (isset($account) && $account && (int)$account->status === 3) ? 'selected' : '' }}>登录失效</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="bottom">
        <div class="button-container">
            <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                <i class="layui-icon layui-icon-ok"></i> 提交
            </button>
            <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                <i class="layui-icon layui-icon-refresh"></i> 重置
            </button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form,
        layer = layui.layer,
        $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                });
            }
        }
    });

    var editId = $('#id').val();
    var isEdit = !!editId;

    form.render();

    form.on('submit(save)', function (data) {
        var url = isEdit ? '/admin/cmspro/freebuffproxy/accounts/' + editId : '/admin/cmspro/freebuffproxy/accounts';
        var method = isEdit ? 'PUT' : 'POST';
        var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
        $.ajax({
            url: url,
            type: method,
            dataType: 'json',
            data: data.field,
            success: function (res) {
                layer.close(loadIdx);
                if (res.success) {
                    layer.msg(res.message || (isEdit ? '编辑成功' : '新增成功'), { icon: 1, time: 1000 }, function () {
                        try {
                            if (parent && parent.layui && parent.layui.table) {
                                parent.layui.table.reload('accountTable');
                            }
                        } catch (e) {}
                        if (parent && parent.layui && parent.layui.layer) {
                            parent.layui.layer.closeAll();
                        }
                    });
                } else {
                    layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                }
            },
            error: function (xhr) {
                layer.close(loadIdx);
                if (xhr.status === 401) return;
                var msg = '请求失败';
                try {
                    var er = JSON.parse(xhr.responseText);
                    if (er.message) msg = er.message;
                } catch (e) {}
                layer.msg(msg, { icon: 2, time: 1500 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
