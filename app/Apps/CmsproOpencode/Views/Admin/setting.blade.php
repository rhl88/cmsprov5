<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OpenCode 配置管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <i class="fa fa-cog"></i> OpenCode 配置管理
        </div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15">
                <div class="layui-col-md8">
                    <div class="layui-card">
                        <div class="layui-card-header">基础设置</div>
                        <div class="layui-card-body">
                            <form class="layui-form" lay-filter="settingForm" id="settingForm">
                                <div class="layui-form-item">
                                    <label class="layui-form-label">代理前缀</label>
                                    <div class="layui-input-block">
                                        <input type="text" name="proxy_prefix" value="{{ $proxyPrefix }}" class="layui-input">
                                        <div class="layui-form-mid layui-word-aux">对外 API 路径，如 api/opencode/v1</div>
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <label class="layui-form-label">API 密钥</label>
                                    <div class="layui-input-block">
                                        <div class="layui-input-inline" style="width:auto;">
                                            <input type="text" name="proxy_api_key" id="apiKey" value="{{ $proxyApiKey }}" class="layui-input" placeholder="留空不启用鉴权" style="width:360px;">
                                        </div>
                                        <button type="button" class="pear-btn pear-btn-info" id="genKey"><i class="fa fa-refresh"></i> 生成</button>
                                        <div class="layui-form-mid layui-word-aux">外部工具调用时使用的 Bearer Token</div>
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <label class="layui-form-label">调用日志</label>
                                    <div class="layui-input-block">
                                        <input type="checkbox" name="log_enabled" lay-skin="switch" lay-text="开启|关闭" {{ $logEnabled ? 'checked' : '' }}>
                                        <div class="layui-form-mid layui-word-aux">记录每次 AI 调用的模型、耗时、Token 等信息</div>
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <label class="layui-form-label">调试日志</label>
                                    <div class="layui-input-block">
                                        <input type="checkbox" name="debug_enabled" lay-skin="switch" lay-text="开启|关闭" {{ $debugEnabled ? 'checked' : '' }}>
                                        <div class="layui-form-mid layui-word-aux">记录上游 SSE 格式、错误响应等详细信息，用于排查异常。建议仅在排查问题时临时开启。</div>
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <div class="layui-input-block">
                                        <button type="submit" class="pear-btn pear-btn-success"><i class="fa fa-save"></i> 保存配置</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- 模型别名管理 --}}
                    <div class="layui-card" style="margin-top:15px;">
                        <div class="layui-card-header">
                            <i class="fa fa-exchange"></i> 模型别名管理
                            <button type="button" class="pear-btn pear-btn-primary pear-btn-sm" style="float:right;margin-top:4px;" id="addAliasBtn"><i class="fa fa-plus"></i> 新增别名</button>
                        </div>
                        <div class="layui-card-body">
                            <table class="layui-table" lay-size="sm" style="margin-top:0;">
                                <colgroup>
                                    <col width="40">
                                    <col width="200">
                                    <col width="200">
                                    <col width="80">
                                    <col width="160">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>原始模型名</th>
                                        <th>显示别名</th>
                                        <th>排序</th>
                                        <th>操作</th>
                                    </tr>
                                </thead>
                                <tbody id="aliasTableBody">
                                    @forelse($aliases as $alias)
                                    <tr data-id="{{ $alias['id'] }}">
                                        <td>{{ $alias['id'] }}</td>
                                        <td><code>{{ $alias['model_name'] }}</code></td>
                                        <td><code>{{ $alias['display_name'] }}</code></td>
                                        <td>{{ $alias['sort_order'] }}</td>
                                        <td>
                                            <button type="button" class="pear-btn pear-btn-warming pear-btn-sm alias-toggle-btn" data-id="{{ $alias['id'] }}">{{ $alias['status'] ? '禁用' : '启用' }}</button>
                                            <button type="button" class="pear-btn pear-btn-danger pear-btn-sm alias-delete-btn" data-id="{{ $alias['id'] }}">删除</button>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" style="text-align:center;color:#999;">暂无别名配置，模型将使用原始名称</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md4">
                    <div class="layui-card">
                        <div class="layui-card-header"><i class="fa fa-book"></i> 使用说明</div>
                        <div class="layui-card-body" style="font-size:13px;">
                            <fieldset class="layui-elem-field">
                                <legend>支持模型</legend>
                                <div class="layui-field-box">
                                    @foreach ($models as $m)
                                        <code>{{ $m }}</code><br>
                                    @endforeach
                                </div>
                            </fieldset>
                            <fieldset class="layui-elem-field" style="margin-top:10px;">
                                <legend>模型别名说明</legend>
                                <div class="layui-field-box">
                                    <p>为模型设置显示别名后，外部工具看到的模型名为别名，实际请求仍使用原始模型名。</p>
                                    <p>例如：<code>deepseek-v4-flash-free</code> → <code>deepseek-v4-flash</code></p>
                                </div>
                            </fieldset>
                            <fieldset class="layui-elem-field" style="margin-top:10px;">
                                <legend>外部工具对接</legend>
                                <div class="layui-field-box">
                                    <p><b>API 地址：</b></p>
                                    <code>{{ url($proxyPrefix) }}</code>
                                </div>
                            </fieldset>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 新增别名弹窗 --}}
<script type="text/html" id="aliasFormTpl">
<div style="padding:20px 30px 0;">
    <form class="layui-form" lay-filter="aliasForm">
        <div class="layui-form-item">
            <label class="layui-form-label">原始模型</label>
            <div class="layui-input-block">
                <select name="model_name" lay-verify="required">
                    @foreach ($models as $m)
                    <option value="{{ $m }}">{{ $m }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">显示别名</label>
            <div class="layui-input-block">
                <input type="text" name="display_name" lay-verify="required" placeholder="如 deepseek-v4-flash" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">排序</label>
            <div class="layui-input-block">
                <input type="number" name="sort_order" value="0" class="layui-input">
            </div>
        </div>
    </form>
</div>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'form'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var form = layui.form;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function() {
                layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                    window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                });
            }
        }
    });

    form.render();

    // 生成 API 密钥
    $('#genKey').click(function() {
        var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        var key = 'sk-';
        for (var i = 0; i < 48; i++) {
            key += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        $('#apiKey').val(key);
    });

    // 保存基础设置
    $('#settingForm').submit(function(e) {
        e.preventDefault();
        var data = $(this).serialize();
        $.ajax({
            url: '/admin/cmspro/opencode/api/setting/save',
            method: 'POST',
            data: data,
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    layer.msg(res.message, { icon: 1 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    // 新增别名
    $('#addAliasBtn').click(function() {
        var html = $('#aliasFormTpl').html();
        layer.open({
            type: 1,
            title: '新增模型别名',
            area: ['480px', '280px'],
            content: html,
            success: function(layero) {
                form.render(null, 'aliasForm');
            },
            btn: ['确定', '取消'],
            yes: function(index, layero) {
                var modelName = layero.find('[name="model_name"]').val();
                var displayName = layero.find('[name="display_name"]').val();
                var sortOrder = layero.find('[name="sort_order"]').val() || 0;
                if (!displayName) {
                    layer.msg('请输入显示别名', {icon: 2});
                    return;
                }
                $.ajax({
                    url: '/admin/cmspro/opencode/api/alias',
                    method: 'POST',
                    data: { model_name: modelName, display_name: displayName, sort_order: sortOrder },
                    dataType: 'json',
                    success: function(res) {
                        if (res.success) {
                            layer.msg(res.message, {icon: 1}, function() {
                                location.reload();
                            });
                        } else {
                            layer.msg(res.message || '添加失败', {icon: 2});
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', {icon: 2});
                    }
                });
            }
        });
    });

    // 切换别名状态
    $(document).on('click', '.alias-toggle-btn', function() {
        var id = $(this).data('id');
        $.ajax({
            url: '/admin/cmspro/opencode/api/alias/' + id + '/toggle',
            method: 'POST',
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    layer.msg(res.message, {icon: 1}, function() {
                        location.reload();
                    });
                } else {
                    layer.msg(res.message || '操作失败', {icon: 2});
                }
            },
            error: function() {
                layer.msg('请求失败', {icon: 2});
            }
        });
    });

    // 删除别名
    $(document).on('click', '.alias-delete-btn', function() {
        var id = $(this).data('id');
        layer.confirm('确定要删除该别名吗？', {icon: 3}, function(confirmIndex) {
            layer.close(confirmIndex);
            $.ajax({
                url: '/admin/cmspro/opencode/api/alias/' + id,
                method: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        layer.msg(res.message, {icon: 1}, function() {
                            location.reload();
                        });
                    } else {
                        layer.msg(res.message || '删除失败', {icon: 2});
                    }
                },
                error: function() {
                    layer.msg('请求失败', {icon: 2});
                }
            });
        });
    });
});
</script>
</body>
</html>
