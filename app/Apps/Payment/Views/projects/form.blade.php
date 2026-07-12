<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>项目表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
    <div class="layui-card">
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="projectTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">基本信息</li>
                    <li>通知配置</li>
                    <li>安全配置</li>
                    <li>API Key</li>
                    <li>退款规则</li>
                </ul>
                <div class="layui-tab-content">
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="projectForm">
                            <input type="hidden" name="id" id="projectId" value="{{ $project->id ?? '' }}">
                            <div class="layui-form-item">
                                <label class="layui-form-label">编码</label>
                                <div class="layui-input-block">
                                    <input type="text" name="code" value="{{ $project->code ?? '' }}" placeholder="项目唯一编码" class="layui-input" {{ $project ? 'readonly' : '' }}>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">名称</label>
                                <div class="layui-input-block">
                                    <input type="text" name="name" value="{{ $project->name ?? '' }}" placeholder="项目名称" class="layui-input" lay-verify="required">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">描述</label>
                                <div class="layui-input-block">
                                    <textarea name="description" placeholder="项目描述" class="layui-textarea">{{ $project->description ?? '' }}</textarea>
                                </div>
                            </div>
                            <div class="layui-form-item" style="text-align:center;margin-top:20px;">
                                <button class="layui-btn" lay-submit lay-filter="btnSave">保存</button>
                                <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="notifyForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">通知地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="notify_url" value="{{ $project->notify_url ?? '' }}" placeholder="支付结果异步通知URL" class="layui-input">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">回调地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="callback_url" value="{{ $project->callback_url ?? '' }}" placeholder="支付完成后跳转URL" class="layui-input">
                                </div>
                            </div>
                            <div class="layui-form-item" style="text-align:center;margin-top:20px;">
                                <button class="layui-btn" lay-submit lay-filter="btnSaveNotify">保存</button>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="securityForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">IP白名单</label>
                                <div class="layui-input-block">
                                    <textarea name="ip_whitelist" placeholder="每行一个IP地址" class="layui-textarea" style="height:120px;">{{ is_array($project->ip_whitelist ?? null) ? implode("\n", $project->ip_whitelist) : ($project->ip_whitelist ?? '') }}</textarea>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">速率限制</label>
                                <div class="layui-input-inline" style="width:150px;">
                                    <input type="number" name="rate_limit" value="{{ $project->rate_limit ?? 60 }}" placeholder="每分钟请求次数" class="layui-input">
                                </div>
                                <div class="layui-form-mid layui-word-aux">次/分钟</div>
                            </div>
                            <div class="layui-form-item" style="text-align:center;margin-top:20px;">
                                <button class="layui-btn" lay-submit lay-filter="btnSaveSecurity">保存</button>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <table id="apikey-table" lay-filter="apikey-table"></table>
                        <div style="margin-top:10px;">
                            <button class="layui-btn layui-btn-sm" id="btnGenerateKey"><i class="fa fa-plus"></i> 生成新密钥</button>
                        </div>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="refundRuleForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">自动退款</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="auto_refund" lay-skin="switch" lay-text="开启|关闭" {{ ($project->refundRule->auto_refund ?? 0) ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">退款天数</label>
                                <div class="layui-input-inline" style="width:150px;">
                                    <input type="number" name="refund_days" value="{{ $project->refundRule->refund_days ?? 30 }}" placeholder="可退款天数" class="layui-input">
                                </div>
                                <div class="layui-form-mid layui-word-aux">天</div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">部分退款</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="partial_refund" lay-skin="switch" lay-text="允许|禁止" {{ ($project->refundRule->partial_refund ?? 0) ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">审核要求</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="require_review" lay-skin="switch" lay-text="需要|不需要" {{ ($project->refundRule->require_review ?? 0) ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="layui-form-item" style="text-align:center;margin-top:20px;">
                                <button class="layui-btn" lay-submit lay-filter="btnSaveRefundRule">保存</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
</div>

<script type="text/html" id="apikey-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'element'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        element = layui.element;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var projectId = $('#projectId').val();
    var isEdit = projectId ? true : false;

    var tabParam = new URLSearchParams(window.location.search).get('tab');
    if (tabParam === 'apikey') {
        element.tabChange('projectTab', '3');
    }

    function saveForm(data, callback) {
        var url = isEdit ? '/admin/payment/api/projects/' + projectId : '/admin/payment/api/projects';
        var method = isEdit ? 'PUT' : 'POST';
        $.ajax({
            url: url, type: method, contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('保存成功', {icon:1});
                    if (!isEdit && res.data && res.data.id) {
                        projectId = res.data.id;
                        $('#projectId').val(projectId);
                        isEdit = true;
                    }
                    if (callback) callback(res);
                } else {
                    layer.msg(res.message || '保存失败', {icon:2});
                }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
    }

    form.on('submit(btnSave)', function(data) { saveForm(data.field); return false; });

    form.on('submit(btnSaveNotify)', function(data) { saveForm(data.field); return false; });

    form.on('submit(btnSaveSecurity)', function(data) {
        var field = data.field;
        if (field.ip_whitelist) {
            field.ip_whitelist = field.ip_whitelist.split('\n').filter(function(ip){ return ip.trim() !== ''; });
        }
        saveForm(field);
        return false;
    });

    form.on('submit(btnSaveRefundRule)', function(data) {
        var field = data.field;
        field.auto_refund = field.auto_refund === 'on' ? 1 : 0;
        field.partial_refund = field.partial_refund === 'on' ? 1 : 0;
        field.require_review = field.require_review === 'on' ? 1 : 0;
        saveForm(field);
        return false;
    });

    if (isEdit) {
        table.render({
            elem: '#apikey-table',
            url: '/admin/payment/api/projects/' + projectId + '/apikeys',
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 70 },
                { title: 'API Key', field: 'api_key', minWidth: 200 },
                { title: '创建时间', field: 'create_time', width: 170 },
                { title: '操作', toolbar: '#apikey-bar', align: 'center', width: 100 }
            ]],
            skin: false,
            parseData: function(res) {
                return {
                    code: res.code === 0 ? 0 : 1,
                    msg: res.message || '',
                    count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                    data: res.data ? res.data.items : []
                };
            }
        });

        table.on('tool(apikey-table)', function(obj) {
            if (obj.event === 'del') {
                layer.confirm('确定删除此API Key？', {icon:3}, function(idx) {
                    layer.close(idx);
                    $.ajax({
                        url: '/admin/payment/api/projects/' + projectId + '/apikeys/' + obj.data.id,
                        type: 'DELETE', dataType:'json',
                        success: function(res) {
                            if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('apikey-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        }
                    });
                });
            }
        });

        $('#btnGenerateKey').on('click', function() {
            layer.confirm('确定生成新的API Key？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/admin/payment/api/projects/' + projectId + '/regenerate-key',
                    type: 'POST', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('生成成功', {icon:1}, function(){ table.reload('apikey-table'); });
                        } else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        });
    } else {
        $('#btnGenerateKey').addClass('layui-btn-disabled').prop('disabled', true);
    }
});
</script>
</body>
</html>
