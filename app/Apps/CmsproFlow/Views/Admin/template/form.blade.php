<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流 - Agent模板表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        .layui-form-label {
            padding: 9px 4px;
            width: unset;
        }
        .layui-input, .layui-textarea {
            width: 98%;
        }
        .layui-form {
            height: 100%;
        }
        .layui-form > .layui-row {
            height: calc(100vh - 52px);
            overflow-y: auto;
            padding: 15px;
            margin: 0;
        }
        .bottom {
            height: 52px;
            background: #fff;
            border-top: 1px solid #e6e6e6;
            text-align: right;
        }
        .bottom .button-container {
            display: inline-block;
        }
        .bottom .button-container button {
            margin-left: 10px;
        }
        #flowDefinition {
            min-height: 180px;
            font-family: Consolas, Monaco, monospace;
            font-size: 12px;
        }
        #triggerType, #paramsSchema {
            min-height: 80px;
            font-family: Consolas, Monaco, monospace;
            font-size: 12px;
        }
        .form-tip {
            color: #999;
            font-size: 12px;
            line-height: 1.6;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <form class="layui-form" lay-filter="templateForm">
        <input type="hidden" name="id" id="id" value="{{ $id }}">

        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">模板名称</label>
                            <div class="layui-input-block">
                                <input type="text" name="name" id="name" lay-verify="required" maxlength="100" placeholder="如：AI 内容摘要" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">模板标识</label>
                            <div class="layui-input-block">
                                <input type="text" name="alias" id="alias" lay-verify="required|alias" maxlength="50" placeholder="小写字母开头，仅含小写字母数字下划线" class="layui-input" autocomplete="off">
                                <div class="form-tip">小写字母开头，仅含小写字母、数字、下划线，且全局唯一</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">模板分类</label>
                            <div class="layui-input-block">
                                <select name="category" id="category" lay-verify="required">
                                    <option value="common">通用模板</option>
                                    <option value="cron">定时采集</option>
                                    <option value="ai">智能分析</option>
                                    <option value="notice">通知推送</option>
                                    <option value="webhook">HTTP入口</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">描述</label>
                            <div class="layui-input-block">
                                <textarea name="description" id="description" maxlength="500" placeholder="模板用途描述" class="layui-textarea"></textarea>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">图标</label>
                            <div class="layui-input-block">
                                <input type="text" name="icon" id="icon" value="fa fa-cube" class="layui-input">
                                <div class="form-tip">Font Awesome 图标类名</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">排序</label>
                            <div class="layui-input-block">
                                <input type="number" name="sort" id="sort" value="0" min="0" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="status" id="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">触发方式</label>
                            <div class="layui-input-block">
                                <textarea name="trigger_type" id="triggerType" class="layui-textarea" placeholder='{"type":"manual|cron|webhook","cron":"0 3 * * *"}'></textarea>
                                <div class="form-tip">JSON 格式。manual=手动触发, cron=定时触发, webhook=HTTP回调触发
                                    <button type="button" class="layui-btn layui-btn-xs layui-btn-normal" id="btnFormatTrigger"><i class="fa fa-indent"></i> 格式化JSON</button>
                                </div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">工作流定义</label>
                            <div class="layui-input-block">
                                <textarea name="flow_definition" id="flowDefinition" lay-verify="required" class="layui-textarea" placeholder='含 nodes/edges 的 JSON 结构'></textarea>
                                <div class="form-tip">JSON 格式的工作流节点拓扑定义
                                    <button type="button" class="layui-btn layui-btn-xs layui-btn-normal" id="btnFormatFlow"><i class="fa fa-indent"></i> 格式化JSON</button>
                                </div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">提示词模板</label>
                            <div class="layui-input-block">
                                <textarea name="prompt_hint" id="promptHint" class="layui-textarea" placeholder="用户输入提示词，含参数占位符 {param}。用户点击模板时自动填入此处供编辑"></textarea>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">参数 Schema</label>
                            <div class="layui-input-block">
                                <textarea name="params_schema" id="paramsSchema" class="layui-textarea" placeholder='JSON Schema 定义用户需提供的参数'></textarea>
                                <div class="form-tip">JSON 格式的参数声明
                                    <button type="button" class="layui-btn layui-btn-xs layui-btn-normal" id="btnFormatParams"><i class="fa fa-indent"></i> 格式化JSON</button>
                                </div>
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
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
    layui.use(['form', 'layer', 'jquery'], function () {
        var form = layui.form, layer = layui.layer, $ = layui.jquery;
        var id = parseInt('{{ $id }}') || 0;
        var isEdit = id > 0;

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function () {
                    layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                        parent.location.href = '/admin/login';
                    });
                }
            }
        });

        // 自定义别名校验
        form.verify({
            alias: function (value) {
                if (!/^[a-z][a-z0-9_]*$/.test(value)) {
                    return '别名需小写字母开头，仅含小写字母、数字、下划线';
                }
            }
        });

        // 编辑：回填数据
        if (isEdit) {
            $.ajax({
                url: '{{ route("cmspro.flow.admin.template.list") }}',
                type: 'GET',
                data: { id: id, page: 1, page_size: 1 },
                dataType: 'json',
                success: function (res) {
                    if (res.code === 0 && res.data && res.data.items && res.data.items.length > 0) {
                        var item = res.data.items[0];
                        // JSON 字段如果已经是对象则格式化为字符串
                        function fmtJson(val) {
                            if (!val) return '';
                            if (typeof val === 'object') {
                                try { return JSON.stringify(val, null, 2); } catch(e) { return String(val); }
                            }
                            return val;
                        }
                        var fields = {
                            id: item.id,
                            name: item.name || '',
                            alias: item.alias || '',
                            category: item.category || 'common',
                            description: item.description || '',
                            icon: item.icon || 'fa fa-cube',
                            sort: item.sort || 0,
                            status: parseInt(item.status) === 1,
                            trigger_type: fmtJson(item.trigger_type),
                            flow_definition: fmtJson(item.flow_definition),
                            prompt_hint: item.prompt_hint || '',
                            params_schema: fmtJson(item.params_schema),
                        };
                        form.val('templateForm', fields);
                        form.render();
                    }
                }
            });
        }

        // 格式化 JSON 辅助函数
        function formatJson(selector, msg) {
            var raw = ($(selector).val() || '').trim();
            if (!raw) { return; }
            try {
                var obj = JSON.parse(raw);
                $(selector).val(JSON.stringify(obj, null, 2));
                layer.msg(msg || '已格式化', { icon: 1, time: 800 });
            } catch(e) {
                layer.msg('JSON 格式错误：' + e.message, { icon: 2 });
            }
        }

        $('#btnFormatTrigger').click(function () { formatJson('#triggerType', '触发方式已格式化'); });
        $('#btnFormatFlow').click(function () { formatJson('#flowDefinition', '工作流定义已格式化'); });
        $('#btnFormatParams').click(function () { formatJson('#paramsSchema', '参数Schema已格式化'); });

        // 提交
        form.on('submit(save)', function (data) {
            var field = data.field;
            field.status = $('#status').is(':checked') ? 1 : 0;
            field.sort = parseInt(field.sort, 10) || 0;

            // 校验 JSON 字段合法性
            var jsonFields = [
                { key: 'trigger_type', selector: '#triggerType' },
                { key: 'flow_definition', selector: '#flowDefinition' },
                { key: 'params_schema', selector: '#paramsSchema' },
            ];
            for (var i = 0; i < jsonFields.length; i++) {
                var raw = ($(jsonFields[i].selector).val() || '').trim();
                if (raw) {
                    try {
                        JSON.parse(raw);
                        field[jsonFields[i].key] = raw;
                    } catch(e) {
                        layer.msg(jsonFields[i].key + ' 不是有效的 JSON 格式', { icon: 2 });
                        return false;
                    }
                } else {
                    field[jsonFields[i].key] = null;
                }
            }

            $.ajax({
                url: '{{ route("cmspro.flow.admin.template.save") }}',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(field),
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function () {
                            var index = parent.layer.getFrameIndex(window.name);
                            parent.layer.close(index);
                            parent.layui.table.reload('templateTable');
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                },
                error: function () { layer.msg('请求失败', { icon: 2, time: 1500 }); }
            });
            return false;
        });
    });
    </script>
</body>
</html>
