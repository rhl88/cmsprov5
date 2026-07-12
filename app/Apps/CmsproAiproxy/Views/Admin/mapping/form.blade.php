<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>映射编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <form class="layui-form" lay-filter="mappingForm">
                <input type="hidden" name="id" id="mappingId">
                <div class="layui-form-item">
                    <label class="layui-form-label">分类</label>
                    <div class="layui-input-block">
                        <select name="category_id" id="categorySelect" lay-verify="required">
                            <option value="">请选择分类</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">渠道</label>
                    <div class="layui-input-block">
                        <select name="channel_id" id="channelSelect" lay-verify="required">
                            <option value="">请选择渠道</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">实际模型名</label>
                    <div class="layui-input-block">
                        <input type="text" name="actual_model" lay-verify="required" placeholder="请输入实际模型名，如 qwen-plus" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">客户端模型名</label>
                    <div class="layui-input-block">
                        <input type="text" name="client_model" placeholder="客户端可见的模型名，留空等于实际模型名" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">能力标签</label>
                    <div class="layui-input-block" id="capabilitiesBlock">
                        <input type="checkbox" name="cap_chat" lay-skin="primary" title="对话" checked>
                        <input type="checkbox" name="cap_vision" lay-skin="primary" title="视觉">
                        <input type="checkbox" name="cap_tools" lay-skin="primary" title="工具调用">
                        <input type="checkbox" name="cap_json_mode" lay-skin="primary" title="JSON模式">
                        <input type="checkbox" name="cap_stream" lay-skin="primary" title="流式" checked>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">参数规则</label>
                    <div class="layui-input-block">
                        <textarea name="parameter_rules" placeholder='JSON配置，如 {"temperature":{"max":2},"max_tokens":{"default":4096}}' class="layui-textarea" rows="3"></textarea>
                        <div class="layui-form-mid layui-word-aux">定义参数范围和默认值，客户端传参超出范围时按规则处理</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">模型别名</label>
                    <div class="layui-input-block">
                        <textarea name="model_aliases" placeholder='JSON数组，如 ["gpt-4o","gpt-4o-2024-05-13"]' class="layui-textarea" rows="2"></textarea>
                        <div class="layui-form-mid layui-word-aux">多个客户端模型名映射到同一个上游模型</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">优先级</label>
                    <div class="layui-input-block">
                        <input type="number" name="priority" value="0" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center;margin-top:30px">
                    <button class="layui-btn" lay-submit lay-filter="submitForm">保存</button>
                    <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function() {
    var form = layui.form,
        layer = layui.layer,
        $ = layui.jquery;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var editId = new URLSearchParams(window.location.search).get('id');
    var copyId = new URLSearchParams(window.location.search).get('copy_id');
    var isCopy = !!copyId;

    // 加载分类下拉选项
    $.get('/admin/cmspro/aiproxy/api/categories/all', function(r) {
        if (r.code === 0 && r.data) {
            var html = '<option value="">请选择分类</option>';
            for (var i = 0; i < r.data.length; i++) {
                html += '<option value="' + r.data[i].id + '">' + r.data[i].name + '</option>';
            }
            $('#categorySelect').html(html);
            if (editId || copyId) { loadMappingData(); } else { form.render('select'); }
        }
    });

    // 加载渠道下拉选项
    $.get('/admin/cmspro/aiproxy/api/channels', { page: 1, limit: 200, status: 1 }, function(r) {
        if (r.code === 0 && r.data && r.data.items) {
            var html = '<option value="">请选择渠道</option>';
            for (var i = 0; i < r.data.items.length; i++) {
                html += '<option value="' + r.data.items[i].id + '">' + r.data.items[i].name + '</option>';
            }
            $('#channelSelect').html(html);
            if (editId || copyId) { loadMappingData(); } else { form.render('select'); }
        }
    });

    // 编辑/复制模式：加载映射数据
    var dataLoaded = false;
    function loadMappingData() {
        if (dataLoaded) return;
        // 确保分类和渠道下拉都已加载
        if ($('#categorySelect option').length <= 1 || $('#channelSelect option').length <= 1) return;
        dataLoaded = true;

        var loadId = copyId || editId;
        $.get('/admin/cmspro/aiproxy/api/mappings/' + loadId, function(r) {
            if (r.code === 0 && r.data) {
                var d = r.data;
                form.val('mappingForm', d);

                // 回显能力复选框
                var caps = d.capabilities || [];
                if (caps.length > 0) {
                    $('#capabilitiesBlock input[type=checkbox]').each(function() {
                        var capName = $(this).attr('name').replace('cap_', '');
                        $(this).prop('checked', caps.indexOf(capName) >= 0);
                    });
                }

                // 回显JSON字段为字符串
                if (d.parameter_rules) {
                    $('textarea[name="parameter_rules"]').val(typeof d.parameter_rules === 'string' ? d.parameter_rules : JSON.stringify(d.parameter_rules));
                }
                if (d.model_aliases) {
                    $('textarea[name="model_aliases"]').val(typeof d.model_aliases === 'string' ? d.model_aliases : JSON.stringify(d.model_aliases));
                }

                // 复制模式：清除id，作为新建记录
                if (isCopy) {
                    $('#mappingId').val('');
                }
                form.render('select');
                form.render('checkbox');
            } else {
                layer.msg(r.message || '加载数据失败', {icon:2});
            }
        });
    }

    form.on('submit(submitForm)', function(d) {
        var url = editId ? '/admin/cmspro/aiproxy/api/mappings/' + editId : '/admin/cmspro/aiproxy/api/mappings';
        var method = editId ? 'PUT' : 'POST';

        // 构建 capabilities 数组
        var caps = [];
        if (d.field.cap_chat === '1' || d.field.cap_chat === 'on') caps.push('chat');
        if (d.field.cap_vision === '1' || d.field.cap_vision === 'on') caps.push('vision');
        if (d.field.cap_tools === '1' || d.field.cap_tools === 'on') caps.push('tools');
        if (d.field.cap_json_mode === '1' || d.field.cap_json_mode === 'on') caps.push('json_mode');
        if (d.field.cap_stream === '1' || d.field.cap_stream === 'on') caps.push('stream');

        var payload = {
            category_id: d.field.category_id,
            channel_id: d.field.channel_id,
            actual_model: d.field.actual_model,
            client_model: d.field.client_model || '',
            capabilities: caps,
            parameter_rules: d.field.parameter_rules ? JSON.parse(d.field.parameter_rules) : null,
            model_aliases: d.field.model_aliases ? JSON.parse(d.field.model_aliases) : null,
            priority: d.field.priority,
            status: d.field.status ? 1 : 0
        };

        $.ajax({
            url: url,
            type: method,
            contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(r) {
                if (r.code === 0) {
                    layer.msg('保存成功', {icon:1}, function() {
                        var parentIndex = parent.layer.getFrameIndex(window.name);
                        parent.layer.close(parentIndex);
                        parent.layui.table.reload('mapping-table');
                    });
                } else {
                    layer.msg(r.message || '保存失败', {icon:2});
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
