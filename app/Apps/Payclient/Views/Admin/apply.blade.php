<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>支付配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">申请状态</div>
        <div class="layui-card-body" style="padding: 20px 30px;">
            <div id="statusArea" style="display:none;">
                <div class="layui-row layui-col-space15">
                    <div class="layui-col-md6">
                        <div class="detail-row"><div class="detail-label">项目名称：</div><div class="detail-value" id="appName">-</div></div>
                        <div class="detail-row"><div class="detail-label">联系人：</div><div class="detail-value" id="contactName">-</div></div>
                        <div class="detail-row"><div class="detail-label">联系邮箱：</div><div class="detail-value" id="contactEmail">-</div></div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="detail-row"><div class="detail-label">申请状态：</div><div class="detail-value" id="applyStatus">-</div></div>
                        <div class="detail-row"><div class="detail-label">审核备注：</div><div class="detail-value" id="reviewRemark">-</div></div>
                        <div class="detail-row"><div class="detail-label">申请时间：</div><div class="detail-value" id="createTime">-</div></div>
                    </div>
                </div>
                <div style="margin-top:15px;">
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnRefresh"><i class="fa fa-refresh"></i> 刷新状态</button>
                </div>
            </div>
            <div id="noStatusArea">
                <p style="text-align:center;color:#999;padding:20px 0;">暂无申请记录，请填写下方表单提交申请</p>
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;" id="restoreArea">
        <div class="layui-card-header">恢复已有配置</div>
        <div class="layui-card-body" style="padding: 25px 40px;">
            <div class="layui-form-item">
                <label class="layui-form-label"><span style="color:red;">*</span> Apply Key</label>
                <div class="layui-input-block">
                    <input type="text" id="restoreApplyKey" placeholder="AK_开头的申请标识" class="layui-input" style="max-width:500px;">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label"><span style="color:red;">*</span> Apply Secret</label>
                <div class="layui-input-block">
                    <input type="text" id="restoreApplySecret" placeholder="AS_开头的申请密钥" class="layui-input" style="max-width:500px;">
                </div>
            </div>
            <div class="layui-form-item">
                <div class="layui-input-block">
                    <button type="button" class="layui-btn layui-btn-sm" id="btnRestoreSync"><i class="fa fa-cloud-download"></i> 恢复并同步</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnRestoreSave"><i class="fa fa-save"></i> 仅保存凭证</button>
                </div>
            </div>
            <div style="color:#999;font-size:12px;margin-top:5px;">
                <i class="fa fa-info-circle"></i> 如果您之前已申请过，可使用申请时获得的 apply_key 和 apply_secret 恢复配置
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;" id="applyFormArea">
        <div class="layui-card-header">提交申请</div>
        <div class="layui-card-body" style="padding: 25px 40px;">
            <form class="layui-form" lay-filter="applyForm">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 项目名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="app_name" lay-verify="required" placeholder="请输入项目名称" class="layui-input" style="max-width:500px;">
                    </div>
                </div>
                <div class="layui-form-item layui-form-text">
                    <label class="layui-form-label"><span style="color:red;">*</span> 项目描述</label>
                    <div class="layui-input-block">
                        <textarea name="app_description" lay-verify="required" placeholder="请输入项目描述" class="layui-textarea" style="max-width:500px;"></textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 联系人</label>
                    <div class="layui-input-block">
                        <input type="text" name="contact_name" lay-verify="required" placeholder="请输入联系人姓名" class="layui-input" style="max-width:300px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 邮箱</label>
                    <div class="layui-input-block">
                        <input type="text" name="contact_email" lay-verify="required|email" placeholder="请输入联系邮箱" class="layui-input" style="max-width:300px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 电话</label>
                    <div class="layui-input-block">
                        <input type="text" name="contact_phone" lay-verify="required" placeholder="请输入联系电话" class="layui-input" style="max-width:300px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">通知地址</label>
                    <div class="layui-input-block">
                        <input type="text" name="notify_url" value="{{ url('/api/payclient/notify') }}" placeholder="支付结果异步通知地址" class="layui-input" style="max-width:500px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">回调地址</label>
                    <div class="layui-input-block">
                        <input type="text" name="callback_url" value="{{ url('/user/payclient/orders') }}" placeholder="支付完成跳转地址" class="layui-input" style="max-width:500px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="button" class="layui-btn" lay-submit lay-filter="btnSubmit"><i class="fa fa-paper-plane"></i> 提交申请</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;" id="configArea">
        <div class="layui-card-header">配置信息</div>
        <div class="layui-card-body" style="padding: 25px 40px;">
            <div class="layui-form-item">
                <label class="layui-form-label">API Key</label>
                <div class="layui-input-block" style="display:flex;align-items:center;gap:8px;">
                    <input type="text" id="configAppId" readonly class="layui-input" style="max-width:500px;background:#f2f2f2;">
                    <button type="button" class="layui-btn layui-btn-sm btn-copy" data-target="configAppId"><i class="fa fa-copy"></i></button>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">API Secret</label>
                <div class="layui-input-block" style="display:flex;align-items:center;gap:8px;">
                    <input type="password" id="configAppSecret" readonly class="layui-input" style="max-width:500px;background:#f2f2f2;">
                    <button type="button" class="layui-btn layui-btn-sm" id="btnToggleSecret">显示</button>
                    <button type="button" class="layui-btn layui-btn-sm btn-copy" data-target="configAppSecret"><i class="fa fa-copy"></i></button>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">支付渠道</label>
                <div class="layui-input-block" id="configChannels">
                    <span style="color:#999;">点击"同步配置"获取</span>
                </div>
            </div>
            <div class="layui-form-item">
                <div class="layui-input-block">
                    <button type="button" class="layui-btn layui-btn-sm" id="btnSyncConfig2"><i class="fa fa-cloud-download"></i> 同步配置</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnTestConnection2"><i class="fa fa-plug"></i> 测试连接</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnSaveChannels" style="display:none;"><i class="fa fa-save"></i> 保存渠道配置</button>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;" id="refundArea">
        <div class="layui-card-header">退款设置</div>
        <div class="layui-card-body" style="padding: 25px 40px;">
            <div class="layui-form-item">
                <label class="layui-form-label">允许退款</label>
                <div class="layui-input-block" style="padding-top:8px;">
                    <input type="checkbox" name="refund_enabled" lay-skin="switch" lay-text="开启|关闭" value="1">
                    <span style="color:#999;margin-left:10px;font-size:12px;">开启后用户端可自行申请退款</span>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">退款审核</label>
                <div class="layui-input-block" style="padding-top:8px;">
                    <input type="checkbox" name="refund_review_required" lay-skin="switch" lay-text="开启|关闭" value="1">
                    <span style="color:#999;margin-left:10px;font-size:12px;">开启后用户申请的退款需后台审核通过后才执行</span>
                </div>
            </div>
            <div class="layui-form-item">
                <div class="layui-input-block">
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnSaveRefundSettings"><i class="fa fa-save"></i> 保存设置</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .detail-row { display: flex; line-height: 2; }
    .detail-row .detail-label { width: 100px; color: #999; text-align: right; padding-right: 15px; flex-shrink: 0; }
    .detail-row .detail-value { color: #333; flex: 1; word-break: break-all; }
    .channel-toggles { display: flex; flex-wrap: wrap; gap: 15px; }
    .channel-item { display: flex; align-items: center; gap: 8px; }
    .channel-name { font-size: 14px; color: #333; }
</style>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function(){
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    function loadStatus() {
        $.get('/admin/payclient/api/application/status', function(res) {
            if (res.code === 0 && res.data) {
                var d = res.data;
                $('#statusArea').show();
                $('#noStatusArea').hide();
                $('#applyFormArea').hide();
                $('#restoreArea').hide();
                $('#appName').text(d.app_name || '-');
                $('#contactName').text(d.contact_name || '-');
                $('#contactEmail').text(d.contact_email || '-');
                $('#createTime').text(d.create_time || '-');
                $('#reviewRemark').text(d.review_remark || '-');

                var statusMap = {0: '待审核', 1: '已通过', 2: '已拒绝'};
                var colorMap = {0: 'layui-bg-blue', 1: 'layui-bg-green', 2: 'layui-bg-red'};
                var statusText = statusMap[d.status] || '未知';
                var statusColor = colorMap[d.status] || '';
                $('#applyStatus').html('<span class="layui-badge ' + statusColor + '">' + statusText + '</span>');

                if (d.status === 1) {
                    $('#configArea').show();
                    loadSavedConfig();
                    loadChannelsConfig();
                } else {
                    $('#configArea').hide();
                }
            } else {
                $('#statusArea').hide();
                $('#noStatusArea').show();
                $('#applyFormArea').show();
                $('#restoreArea').show();
            }
        });
    }

    function loadSavedConfig() {
        $.get('/admin/payclient/api/config', function(res) {
            if (res.code === 0 && res.data) {
                if (res.data.app_id) {
                    $('#configAppId').val(res.data.app_id);
                }
                if (res.data.app_secret) {
                    $('#configAppSecret').val(res.data.app_secret);
                }
            }
        });
    }

    loadStatus();

    form.on('submit(btnSubmit)', function(data) {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/application',
            type: 'POST',
            data: data.field,
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('申请已提交', {icon:1}, function(){ loadStatus(); });
                } else {
                    layer.msg(res.message, {icon:2});
                }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
        return false;
    });

    $('#btnRefresh').on('click', function() {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/application/refresh',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) { layer.msg('状态已更新', {icon:1}, function(){ loadStatus(); }); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    });

    function doSyncConfig() {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/application/sync',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    var d = res.data || {};
                    $('#configAppId').val(d.app_id || '');
                    $('#configAppSecret').val(d.app_secret || '');
                    loadChannelsConfig();
                    layer.msg('配置已同步', {icon:1});
                } else {
                    layer.msg(res.message, {icon:2});
                }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    }

    $('#btnSyncConfig2').on('click', function() { doSyncConfig(); });

    function loadChannelsConfig() {
        $.get('/admin/payclient/api/channels/config', function(res) {
            if (res.code === 0 && res.data && res.data.length > 0) {
                var html = '<div class="channel-toggles">';
                for (var i = 0; i < res.data.length; i++) {
                    var ch = res.data[i];
                    var checked = ch.enabled ? ' checked' : '';
                    html += '<div class="channel-item">';
                    html += '<span class="channel-name">' + ch.name + '</span>';
                    html += '<input type="checkbox" name="channel_toggle" value="' + ch.id + '" lay-skin="switch" lay-text="开|关"' + checked + '>';
                    html += '</div>';
                }
                html += '</div>';
                $('#configChannels').html(html);
                $('#btnSaveChannels').show();
                form.render('checkbox');
            } else {
                $('#configChannels').html('<span style="color:#999;">暂无渠道数据，请先同步配置</span>');
                $('#btnSaveChannels').hide();
            }
        });
    }

    function doSaveChannels() {
        var channelIds = [];
        $('input[name="channel_toggle"]:checked').each(function() {
            channelIds.push(parseInt($(this).val()));
        });

        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/channels/save',
            type: 'POST',
            data: { channel_ids: channelIds },
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) { layer.msg('渠道配置已保存', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    }

    $('#btnSaveChannels').on('click', function() { doSaveChannels(); });

    function doTestConnection() {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/config/test',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) { layer.msg('连接成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    }

    $('#btnTestConnection2').on('click', function() { doTestConnection(); });

    $(document).on('click', '.btn-copy', function() {
        var target = $(this).data('target');
        var input = document.getElementById(target);
        if (input) {
            input.select();
            input.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(input.value).then(function() {
                layer.msg('已复制', {icon:1});
            }).catch(function() {
                layer.msg('复制失败', {icon:2});
            });
        }
    });

    $(document).on('click', '#btnToggleSecret', function() {
        var input = $('#configAppSecret');
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            $(this).text('隐藏');
        } else {
            input.attr('type', 'password');
            $(this).text('显示');
        }
    });

    function doRestore(sync) {
        var applyKey = $('#restoreApplyKey').val().trim();
        var applySecret = $('#restoreApplySecret').val().trim();
        if (!applyKey || !applySecret) {
            layer.msg('请填写 Apply Key 和 Apply Secret', {icon:2});
            return;
        }
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/application/restore',
            type: 'POST',
            data: { apply_key: applyKey, apply_secret: applySecret, sync: sync },
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg(res.message, {icon:1}, function(){ loadStatus(); });
                } else {
                    layer.msg(res.message, {icon:2});
                }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    }

    $('#btnRestoreSync').on('click', function() { doRestore(true); });
    $('#btnRestoreSave').on('click', function() { doRestore(false); });

    function loadRefundSettings() {
        $.get('/admin/payclient/api/refund-settings', function(res) {
            if (res.code === 0 && res.data) {
                $('input[name="refund_enabled"]').prop('checked', res.data.refund_enabled === true || res.data.refund_enabled === '1' || res.data.refund_enabled === 1);
                $('input[name="refund_review_required"]').prop('checked', res.data.refund_review_required === true || res.data.refund_review_required === '1' || res.data.refund_review_required === 1);
            }
        });
        form.render('checkbox');
    }

    loadRefundSettings();

    $('#btnSaveRefundSettings').on('click', function() {
        var enabled = $('input[name="refund_enabled"]').is(':checked') ? 1 : 0;
        var reviewRequired = $('input[name="refund_review_required"]').is(':checked') ? 1 : 0;
        $.ajax({
            url: '/admin/payclient/api/refund-settings',
            type: 'POST',
            data: { refund_enabled: enabled, refund_review_required: reviewRequired },
            dataType: 'json',
            success: function(res) {
                if (res.code === 0) { layer.msg('退款设置已保存', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
    });
});
</script>
</body>
</html>
