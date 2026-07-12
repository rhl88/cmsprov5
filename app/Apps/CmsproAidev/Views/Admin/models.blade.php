<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI开发助手 - 模型管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .page-toolbar { padding: 12px 20px; border-bottom: 1px solid #ebeef5; display: flex; justify-content: space-between; align-items: center; }
        .page-toolbar .toolbar-title { font-size: 16px; font-weight: 600; color: #333; }
        .page-toolbar .toolbar-actions { display: flex; gap: 8px; }
        .model-form .layui-form-label { width: 110px; }
        .model-form .layui-input-block { margin-left: 140px; }
        .model-form .layui-input { width: 360px; }
        .model-form .layui-textarea { width: 360px; min-height: 60px; }
        .model-form .tips { color: #999; font-size: 12px; padding-top: 4px; }
        .api-key-status { font-size: 12px; color: #999; margin-left: 8px; }
        .api-key-status.set { color: #52c41a; }
    </style>
</head>
<body>
<div class="pear-container" style="padding: 0;">
    <div class="layui-card">
        <div class="layui-card-body" style="padding: 0;">
            <div class="page-toolbar">
                <div class="toolbar-title"><i class="fa fa-cog"></i> 模型管理</div>
                <div class="toolbar-actions">
                    <button class="pear-btn pear-btn-primary" id="btnAdd"><i class="fa fa-plus"></i> 新建模型</button>
                    <button class="pear-btn" id="btnRefresh"><i class="fa fa-refresh"></i> 刷新</button>
                    <button class="pear-btn pear-btn-normal" id="btnTestConn"><i class="fa fa-plug"></i> 测试连接</button>
                </div>
            </div>
            <table id="modelTable" lay-filter="modelTable"></table>
        </div>
    </div>
</div>

<!-- 操作列模板 -->
<script type="text/html" id="modelActionsTpl">
@verbatim
{{# if(d.is_default !== 1){ }}
<button class="layui-btn layui-btn-xs layui-btn-normal" lay-event="setDefault">设为默认</button>
{{# } else { }}
<span class="layui-badge layui-bg-green">默认</span>
{{# } }}
<button class="layui-btn layui-btn-xs" lay-event="edit"> 编辑</button>
{{# if(d.status === 1){ }}
<button class="layui-btn layui-btn-xs layui-btn-danger" lay-event="toggleStatus">禁用</button>
{{# } else { }}
<button class="layui-btn layui-btn-xs layui-btn-success" lay-event="toggleStatus">启用</button>
{{# } }}
<button class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del"> 删除</button>
@endverbatim
</script>

<!-- API Key 状态模板 -->
<script type="text/html" id="apiKeyTpl">
@verbatim
{{# if(d.has_api_key){ }}
<span class="api-key-status set"><i class="fa fa-check-circle"></i> 已设置</span>
{{# } else { }}
<span class="api-key-status"><i class="fa fa-times-circle"></i> 未设置</span>
{{# } }}
@endverbatim
</script>

<!-- 状态模板 -->
<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">启用</span>
{{# } else { }}
<span class="layui-badge">禁用</span>
{{# } }}
@endverbatim
</script>

<!-- 支持图片模板 -->
<script type="text/html" id="visionTpl">
@verbatim
{{# if(d.supports_vision === 1){ }}
<span class="layui-badge layui-bg-blue">支持</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">不支持</span>
{{# } }}
@endverbatim
</script>

<!-- 工具支持模板 -->
<script type="text/html" id="toolsTpl">
@verbatim
{{# if(d.supports_tools === 1){ }}
<span class="layui-badge layui-bg-blue">支持</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">不支持</span>
{{# } }}
@endverbatim
</script>

<!-- 新建/编辑模型弹窗 -->
<div id="modelFormDialog" style="display: none; padding: 0;">
    <form class="layui-form model-form" lay-filter="modelForm" style="padding: 20px 30px;">
        <input type="hidden" name="id">
        <div class="layui-form-item">
            <label class="layui-form-label">名称</label>
            <div class="layui-input-block">
                <input type="text" name="name" required lay-verify="required" placeholder="如：默认对话模型" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">提供商</label>
            <div class="layui-input-block">
                <select name="provider" lay-filter="provider">
                    <option value="openai">OpenAI</option>
                    <option value="deepseek">DeepSeek</option>
                    <option value="custom">自定义</option>
                </select>
            </div>
        </div>
        
        <div class="layui-form-item">
            <label class="layui-form-label">API 地址</label>
            <div class="layui-input-block">
                <input type="text" name="api_base" placeholder="留空使用提供商默认地址" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">模型标识</label>
            <div class="layui-input-block">
                <input type="text" name="model" required lay-verify="required" placeholder="如：gpt-4o、deepseek-chat" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">API Key</label>
            <div class="layui-input-block">
                <input type="password" name="api_key" placeholder="编辑时留空表示不修改" class="layui-input">
                <div class="tips">系统将加密存储，列表中仅显示是否已设置。</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">最大 Token</label>
            <div class="layui-input-block">
                <input type="number" name="max_tokens" value="4000" min="100" placeholder="如：4000" class="layui-input">
                <div class="tips">单次AI响应的最大Token数量，留空使用模型默认值，建议 4000-16000。</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">创造性参数</label>
            <div class="layui-input-block">
                <input type="number" name="temperature" value="0.7" min="0" max="2" step="0.1" placeholder="0-2 之间" class="layui-input">
                <div class="tips">0-2之间，越高越有创造性，越低越精确。</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">支持图片</label>
            <div class="layui-input-block">
                <input type="checkbox" name="supports_vision" lay-skin="switch" lay-text="支持|不支持" value="1">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">支持工具</label>
            <div class="layui-input-block">
                <input type="checkbox" name="supports_tools" lay-skin="switch" lay-text="支持|不支持" value="1" checked>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">设为默认</label>
            <div class="layui-input-block">
                <input type="checkbox" name="is_default" lay-skin="switch" lay-text="是|否" value="1">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">状态</label>
            <div class="layui-input-block">
                <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
            </div>
        </div>
        <div class="layui-form-item" style="text-align: right;">
            <button class="pear-btn" type="button" id="btnCancelForm">取消</button>
            <button class="pear-btn pear-btn-primary" lay-submit lay-filter="saveModel">保存</button>
        </div>
    </form>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'table', 'form'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var table = layui.table;
    var form = layui.form;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var API = {
        list: '/api/admin/cmspro/aidev/models/all',
        save: '/api/admin/cmspro/aidev/models',
        update: function(id) { return '/api/admin/cmspro/aidev/models/' + id; },
        del: function(id) { return '/api/admin/cmspro/aidev/models/' + id; },
        setDefault: function(id) { return '/api/admin/cmspro/aidev/models/' + id + '/default'; }
    };

    // 渲染表格
    function renderTable() {
        table.render({
            elem: '#modelTable',
            url: API.list,
            method: 'GET',
            parseData: function(res) {
                return {
                    code: res.code === 0 ? 0 : 1,
                    msg: res.message || '请求失败',
                    data: res.data || []
                };
            },
            cols: [[
                { field: 'id', title: 'ID', width: 70 },
                { field: 'name', title: '名称', width: 160 },
                { field: 'provider', title: '提供商', width: 100 },
                { field: 'model', title: '模型标识', width: 160 },
                { field: 'api_base', title: 'API 地址', minWidth: 200 },
                { field: 'has_api_key', title: 'API Key', width: 100, templet: '#apiKeyTpl' },
                { field: 'max_tokens', title: 'Max Tokens', width: 110 },
                { field: 'temperature', title: 'Temp', width: 80 },
                { field: 'supports_vision', title: '图片', width: 90, templet: '#visionTpl' },
                { field: 'supports_tools', title: '工具', width: 90, templet: '#toolsTpl' },
                { field: 'status', title: '状态', width: 90, templet: '#statusTpl' },
                { field: 'create_time', title: '创建时间', width: 170 },
                { title: '操作', width: 320, fixed: 'right', toolbar: '#modelActionsTpl' }
            ]],
            defaultToolbar: [],
            page: false,
            height: 'full-72'
        });
    }

    renderTable();

    // 刷新
    $('#btnRefresh').on('click', function() {
        table.reload('modelTable');
    });

    // 新建
    $('#btnAdd').on('click', function() {
        openFormDialog({});
    });

    // 取消
    $(document).on('click', '#btnCancelForm', function() {
        layer.closeAll('page');
    });

    // 测试连接（使用默认模型的配置）
    $('#btnTestConn').on('click', function() {
        var loading = layer.load();
        // 从表格数据中找默认模型的 id
        var defaultModelId = null;
        var tableData = table.cache['modelTable'];
        if (tableData) {
            for (var i = 0; i < tableData.length; i++) {
                if (tableData[i].is_default === 1) {
                    defaultModelId = tableData[i].id;
                    break;
                }
            }
        }
        $.post('/api/admin/cmspro/aidev/test-connection', { model_id: defaultModelId }, function(res) {
            layer.close(loading);
            if (res.code === 0 && res.data && res.data.success) {
                layer.msg(res.data.message || '连接成功', { icon: 1, time: 2000 });
            } else {
                var msg = (res.data && res.data.message) ? res.data.message : '连接失败';
                layer.msg(msg, { icon: 2, time: 3000 });
            }
        }).fail(function() {
            layer.close(loading);
            layer.msg('测试连接请求失败', { icon: 2 });
        });
    });

    // 行操作
    table.on('tool(modelTable)', function(obj) {
        var data = obj.data;
        var event = obj.event;
        if (event === 'edit') {
            openFormDialog(data);
        } else if (event === 'del') {
            layer.confirm('确定删除模型「' + data.name + '」吗？', { title: '删除确认', icon: 3 }, function(index) {
                layer.close(index);
                $.ajax({
                    url: API.del(data.id),
                    type: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('已删除', { icon: 1, time: 1000 });
                            table.reload('modelTable');
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    }
                });
            });
        } else if (event === 'setDefault') {
            $.post(API.setDefault(data.id), function(res) {
                if (res.code === 0) {
                    layer.msg('已设为默认', { icon: 1, time: 1000 });
                    table.reload('modelTable');
                } else {
                    layer.msg(res.message || '设置失败', { icon: 2 });
                }
            });
        } else if (event === 'toggleStatus') {
            var newStatus = data.status === 1 ? 0 : 1;
            $.ajax({
                url: API.update(data.id),
                type: 'PUT',
                data: { status: newStatus },
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg(newStatus === 1 ? '已启用' : '已禁用', { icon: 1, time: 1000 });
                        table.reload('modelTable');
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2 });
                    }
                }
            });
        }
    });

    // 打开表单弹窗
    function openFormDialog(data) {
        var isEdit = !!data.id;
        layer.open({
            type: 1,
            title: isEdit ? '编辑模型' : '新建模型',
            area: ['600px', '560px'],
            shade: 0.3,
            shadeClose: true,
            content: $('#modelFormDialog').html(),
            success: function(layero) {
                var $form = layero.find('form');
                if (isEdit) {
                    $form.find('input[name="id"]').val(data.id);
                    $form.find('input[name="name"]').val(data.name);
                    $form.find('input[name="model"]').val(data.model);
                    $form.find('input[name="api_base"]').val(data.api_base || '');
                    $form.find('input[name="max_tokens"]').val(data.max_tokens || 4000);
                    $form.find('input[name="temperature"]').val(data.temperature || 0.7);
                    $form.find('select[name="provider"]').val(data.provider || 'openai');
                    $form.find('input[name="supports_vision"]').prop('checked', data.supports_vision === 1);
                    $form.find('input[name="supports_tools"]').prop('checked', data.supports_tools === 1);
                    $form.find('input[name="is_default"]').prop('checked', data.is_default === 1);
                    $form.find('input[name="status"]').prop('checked', data.status === 1);
                }
                form.render(null, 'modelForm');
            }
        });
    }

    // 保存
    form.on('submit(saveModel)', function(data) {
        var field = data.field;
        var id = field.id;
        var payload = {
            name: field.name,
            provider: field.provider,
            model: field.model,
            api_base: field.api_base || null,
            max_tokens: parseInt(field.max_tokens) || 4000,
            temperature: parseFloat(field.temperature) || 0.7,
            supports_vision: field.supports_vision === '1' ? 1 : 0,
            supports_tools: field.supports_tools === '1' ? 1 : 0,
            is_default: field.is_default === '1' ? 1 : 0,
            status: field.status === '1' ? 1 : 0
        };
        if (field.api_key) {
            payload.api_key = field.api_key;
        }

        var loading = layer.load();
        if (id) {
            $.ajax({
                url: API.update(id),
                type: 'PUT',
                data: payload,
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 });
                        layer.closeAll('page');
                        table.reload('modelTable');
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        } else {
            $.post(API.save, payload, function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('创建成功', { icon: 1, time: 1000 });
                    layer.closeAll('page');
                    table.reload('modelTable');
                } else {
                    layer.msg(res.message || '创建失败', { icon: 2 });
                }
            }).fail(function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            });
        }
        return false;
    });
});
</script>
</body>
</html>
