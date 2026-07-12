<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>渠道表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .layui-tab-card > .layui-tab-title { background-color: #f8f8f8; }
        .layui-tab-card > .layui-tab-content { padding: 15px 10px; }
        .channel-form-item { margin-bottom: 12px; }
        .channel-form-item .layui-form-label { width: 90px; padding: 9px 5px; }
        .channel-form-item .layui-input-block { margin-left: 100px; }
        #configHint { padding-left: 100px; color: #999; margin-top: 5px; }
    </style>
</head>
<body>
<form class="layui-form" lay-filter="channelForm">
                <input type="hidden" name="id" id="channelId" value="{{ $channel->id ?? '' }}">

                <div class="layui-tab layui-tab-card" lay-filter="channelTab" style="margin-top:0;">
                    <ul class="layui-tab-title">
                        <li class="layui-this">渠道配置</li>
                        <li>渠道参数</li>
                    </ul>
                    <div class="layui-tab-content">

                        <!-- Tab 1: 渠道配置 -->
                        <div class="layui-tab-item layui-show">
                            <div class="layui-form-item channel-form-item">
                                <label class="layui-form-label">编码</label>
                                <div class="layui-input-block">
                                    <input type="text" name="code" value="{{ $channel->code ?? '' }}" placeholder="渠道唯一编码" class="layui-input" lay-verify="required" {{ $channel ? 'readonly' : '' }}>
                                </div>
                            </div>
                            <div class="layui-form-item channel-form-item">
                                <label class="layui-form-label">名称</label>
                                <div class="layui-input-block">
                                    <input type="text" name="name" value="{{ $channel->name ?? '' }}" placeholder="渠道名称" class="layui-input" lay-verify="required">
                                </div>
                            </div>
                            <div class="layui-form-item channel-form-item">
                                <label class="layui-form-label">图标</label>
                                <div class="layui-input-block">
                                    <input type="text" name="icon" value="{{ $channel->icon ?? '' }}" placeholder="图标标识" class="layui-input">
                                </div>
                            </div>
                            <div class="layui-form-item channel-form-item">
                                <label class="layui-form-label">配置项</label>
                                <div class="layui-input-block" id="configSchemaArea">
                                    <div id="configFields"></div>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAddField"><i class="fa fa-plus"></i> 添加配置项</button>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 2: 渠道参数（唯一） -->
                        <div class="layui-tab-item">
                            <div id="envConfigFields"></div>
                            <div id="configHint" style="display:none;">
                                <i class="fa fa-info-circle"></i> 请先在"渠道配置"中定义配置项
                            </div>
                        </div>

                    </div>
                </div>

                <div class="layui-form-item" style="text-align:center;margin-top:20px;">
                    <button class="layui-btn" lay-submit lay-filter="btnSave">保存</button>
                    <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                </div>
            </form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'element'], function(){
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        element = layui.element;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var channelId = $('#channelId').val();
    var isEdit = channelId ? true : false;
    var configSchema = @json($channel->config_schema ?? []);
    var existingConfigData = @json($channelConfig['config'] ?? []);
    var baseUrl = window.location.origin + '/api/payment/v1/notify/';
    var callbackFields = ['notify_url', 'callback_url', 'callbackUrl', 'notifyUrl', 'backUrl', 'frontUrl', 'return_url'];

    function isCallbackField(name) {
        return callbackFields.indexOf(name) !== -1;
    }

    function getCallbackUrl() {
        var code = $('input[name="code"]').val();
        return code ? baseUrl + code : '';
    }

    function renderConfigFields(schema) {
        var html = '';
        if (Array.isArray(schema)) {
            for (var i = 0; i < schema.length; i++) {
                var item = schema[i];
                var itemName = item.name || '';
                var itemType = item.type || 'text';
                var itemTitle = item.title || item.name || '';
                html += '<div class="layui-form-item config-field-item">'
                    + '<div class="layui-inline" style="width:180px;"><input type="text" class="layui-input config-key" value="' + itemName + '" placeholder="键名" readonly style="background:#f5f5f5;"></div>'
                    + '<div class="layui-inline" style="width:100px;"><select class="layui-select config-type"><option value="text"' + (itemType === 'text' ? ' selected' : '') + '>文本</option><option value="password"' + (itemType === 'password' ? ' selected' : '') + '>密码</option><option value="textarea"' + (itemType === 'textarea' ? ' selected' : '') + '>多行</option></select></div>'
                    + '<div class="layui-inline" style="width:150px;"><input type="text" class="layui-input config-title" value="' + itemTitle + '" placeholder="标题"></div>'
                    + '<div class="layui-inline"><button type="button" class="layui-btn layui-btn-sm layui-btn-danger btnRemoveField"><i class="fa fa-remove"></i></button></div>'
                    + '</div>';
            }
        } else if (typeof schema === 'object' && schema !== null) {
            for (var key in schema) {
                if (!schema.hasOwnProperty(key)) continue;
                var val = typeof schema[key] === 'object' ? JSON.stringify(schema[key]) : schema[key];
                html += '<div class="layui-form-item config-field-item">'
                    + '<div class="layui-inline"><input type="text" class="layui-input config-key" value="' + key + '" placeholder="键名" style="width:150px;"></div>'
                    + '<div class="layui-inline"><input type="text" class="layui-input config-value" val="' + val + '" placeholder="默认值" style="width:250px;"></div>'
                    + '<div class="layui-inline"><button type="button" class="layui-btn layui-btn-sm layui-btn-danger btnRemoveField"><i class="fa fa-remove"></i></button></div>'
                    + '</div>';
            }
        }
        $('#configFields').html(html);
        layui.form.render('select');
    }

    function renderEnvConfigFields(schema, existingConfig) {
        var $container = $('#envConfigFields');
        var $hint = $('#configHint');

        if (!Array.isArray(schema) || schema.length === 0) {
            $container.html('');
            $hint.show();
            return;
        }

        $hint.hide();
        var html = '';

        for (var i = 0; i < schema.length; i++) {
            var item = schema[i];
            var itemName = item.name || '';
            var itemType = item.type || 'text';
            var itemTitle = item.title || itemName;
            var existingValue = existingConfig && existingConfig[itemName] !== undefined ? existingConfig[itemName] : '';

            if (isCallbackField(itemName) && !existingValue) {
                existingValue = getCallbackUrl();
            }

            var inputHtml = '';
            if (itemType === 'textarea') {
                inputHtml = '<textarea class="layui-textarea env-config-value" name="env_' + itemName + '" placeholder="请输入' + itemTitle + '">' + existingValue + '</textarea>';
            } else if (itemType === 'password') {
                inputHtml = '<input type="password" class="layui-input env-config-value" name="env_' + itemName + '" value="' + existingValue + '" placeholder="请输入' + itemTitle + '">';
            } else {
                inputHtml = '<input type="text" class="layui-input env-config-value" name="env_' + itemName + '" value="' + existingValue + '" placeholder="请输入' + itemTitle + '">';
            }

            html += '<div class="layui-form-item channel-form-item">'
                + '<label class="layui-form-label">' + itemTitle + '</label>'
                + '<div class="layui-input-block">'
                + inputHtml
                + '</div>'
                + '</div>';
        }

        $container.html(html);
    }

    function refreshEnvConfigs() {
        var currentSchema = buildConfigSchema();
        renderEnvConfigFields(currentSchema, existingConfigData);
    }

    renderConfigFields(configSchema);
    refreshEnvConfigs();

    $('input[name="code"]').on('change', function() {
        refreshEnvConfigs();
    });

    $('#btnAddField').on('click', function() {
        var html = '<div class="layui-form-item config-field-item">'
            + '<div class="layui-inline" style="width:180px;"><input type="text" class="layui-input config-key" value="" placeholder="键名" style="width:180px;"></div>'
            + '<div class="layui-inline" style="width:100px;"><select class="layui-select config-type"><option value="text">文本</option><option value="password">密码</option><option value="textarea">多行</option></select></div>'
            + '<div class="layui-inline" style="width:150px;"><input type="text" class="layui-input config-title" value="" placeholder="标题"></div>'
            + '<div class="layui-inline"><button type="button" class="layui-btn layui-btn-sm layui-btn-danger btnRemoveField"><i class="fa fa-remove"></i></button></div>'
            + '</div>';
        $('#configFields').append(html);
        layui.form.render('select');
        refreshEnvConfigs();
    });

    $(document).on('click', '.btnRemoveField', function() {
        $(this).closest('.config-field-item').remove();
        refreshEnvConfigs();
    });

    function buildConfigSchema() {
        var schema = [];
        $('.config-field-item').each(function() {
            var name = $(this).find('.config-key').val();
            var type = $(this).find('.config-type').val() || 'text';
            var title = $(this).find('.config-title').val() || name;
            if (name) { schema.push({name: name, type: type, title: title}); }
        });
        return schema;
    }

    function buildEnvConfig() {
        var config = {};
        $('.env-config-value').each(function() {
            var name = $(this).attr('name').replace('env_', '');
            var value = $(this).val();
            config[name] = value;
        });
        return config;
    }

    form.on('submit(btnSave)', function(data) {
        var field = data.field;
        field.config_schema = buildConfigSchema();

        var envConfig = buildEnvConfig();

        var url = isEdit ? '/admin/payment/api/channels/' + channelId : '/admin/payment/api/channels';
        var method = isEdit ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            type: method,
            contentType: 'application/json',
            data: JSON.stringify(field),
            success: function(res) {
                if (res.code === 0) {
                    var savedChannelId = isEdit ? channelId : res.data.id;

                    if (Object.keys(envConfig).length > 0) {
                        $.ajax({
                            url: '/admin/payment/api/channels/' + savedChannelId + '/config',
                            type: 'PUT',
                            contentType: 'application/json',
                            data: JSON.stringify({config: envConfig}),
                            success: function() {
                                layer.msg('保存成功', {icon:1}, function() {
                                    if (!isEdit) {
                                        var parentIndex = parent.layer.getFrameIndex(window.name);
                                        parent.layer.close(parentIndex);
                                        parent.layui.table.reload('channel-table');
                                    }
                                });
                            },
                            error: function() { layer.msg('渠道参数保存失败', {icon:2}); }
                        });
                    } else {
                        layer.msg('保存成功', {icon:1}, function() {
                            if (!isEdit) {
                                var parentIndex = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(parentIndex);
                                parent.layui.table.reload('channel-table');
                            }
                        });
                    }
                } else {
                    layer.msg(res.message || '保存失败', {icon:2});
                }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
        return false;
    });
});
</script>
</body>
</html>
