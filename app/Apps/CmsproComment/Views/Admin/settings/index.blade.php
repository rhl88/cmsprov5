<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>评论设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">评论设置</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="commentForm">
                <div class="layui-form-item">
                    <label class="layui-form-label">评论审核</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="need_review" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['need_review'] ?? 1) ? 'checked' : '' }}>
                        <div class="layui-form-mid layui-word-aux">开启后新评论需管理员审核后才能显示</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">匿名评论</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="enable_anonymous" lay-skin="switch" lay-text="允许|禁止" {{ ($configs['enable_anonymous'] ?? 0) ? 'checked' : '' }}>
                        <div class="layui-form-mid layui-word-aux">开启后未登录用户可使用昵称和邮箱提交评论</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">用户端</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="enable_user_terminal" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['enable_user_terminal'] ?? 0) ? 'checked' : '' }}>
                        <div class="layui-form-mid layui-word-aux">开启后用户可在用户端查看和管理自己的评论</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">嵌套深度</label>
                    <div class="layui-input-block">
                        <input type="number" name="max_depth" value="{{ $configs['max_depth'] ?? 3 }}" class="layui-input" style="width:120px;" min="1" max="10">
                        <div class="layui-form-mid layui-word-aux">评论回复的最大嵌套层级，超过此深度将平铺显示</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">每页评论数</label>
                    <div class="layui-input-block">
                        <input type="number" name="per_page" value="{{ $configs['per_page'] ?? 20 }}" class="layui-input" style="width:120px;" min="5" max="100">
                        <div class="layui-form-mid layui-word-aux">评论列表每页显示数量</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">启用点赞</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="enable_like" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['enable_like'] ?? 1) ? 'checked' : '' }}>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">启用点踩</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="enable_dislike" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['enable_dislike'] ?? 0) ? 'checked' : '' }}>
                    </div>
                </div>
                <div class="layui-form-item layui-form-text">
                    <label class="layui-form-label">敏感词</label>
                    <div class="layui-input-block">
                        <textarea name="sensitive_words" class="layui-textarea" style="height:120px;" placeholder="每行一个敏感词">{{ $configs['sensitive_words'] ?? '' }}</textarea>
                        <div class="layui-form-mid layui-word-aux">每行一个敏感词，评论中包含敏感词将被替换为 ***</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">评论间隔</label>
                    <div class="layui-input-block">
                        <input type="number" name="comment_interval" value="{{ $configs['comment_interval'] ?? 30 }}" class="layui-input" style="width:120px;" min="0" max="3600">
                        <div class="layui-form-mid layui-word-aux">同一用户/IP 两次评论的最小间隔秒数，0表示不限制</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button class="layui-btn layui-btn-md" lay-submit lay-filter="saveSettings">
                            <i class="layui-icon layui-icon-ok"></i> 保存设置
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">嵌入代码生成器</div>
        <div class="layui-card-body">
            <div class="layui-form-item">
                <label class="layui-form-label">目标类型</label>
                <div class="layui-input-block">
                    <input type="text" id="embed-target-type" value="Content" class="layui-input" style="width:200px;" placeholder="如 Content、Topic、Page">
                    <div class="layui-form-mid layui-word-aux">评论挂载的目标对象类型</div>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">目标ID</label>
                <div class="layui-input-block">
                    <input type="number" id="embed-target-id" value="" class="layui-input" style="width:200px;" placeholder="目标对象的ID">
                    <div class="layui-form-mid layui-word-aux">目标对象的数字ID</div>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">容器选择器</label>
                <div class="layui-input-block">
                    <input type="text" id="embed-container" value="#cmspro-comment" class="layui-input" style="width:200px;" placeholder="CSS选择器">
                    <div class="layui-form-mid layui-word-aux">评论框渲染的容器元素选择器</div>
                </div>
            </div>
            <div class="layui-form-item">
                <div class="layui-input-block">
                    <button class="layui-btn layui-btn-md" id="generate-embed-code">
                        <i class="fa fa-code"></i> 生成嵌入代码
                    </button>
                </div>
            </div>
            <div class="layui-form-item" id="embed-code-wrapper" style="display:none;">
                <label class="layui-form-label">嵌入代码</label>
                <div class="layui-input-block">
                    <textarea id="embed-code-output" class="layui-textarea" style="height:120px;font-family:monospace;font-size:13px;" readonly></textarea>
                    <div class="layui-form-mid layui-word-aux" style="margin-top:6px;">将以上代码复制粘贴到目标页面的 HTML 中即可显示评论框</div>
                    <button class="layui-btn layui-btn-sm layui-btn-normal" style="margin-top:8px;" id="copy-embed-code">
                        <i class="fa fa-copy"></i> 复制代码
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery'], function() {
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 保存设置
    form.on('submit(saveSettings)', function(data) {
        var formData = {};

        var commentData = $('form[lay-filter="commentForm"]').serializeArray();
        commentData.forEach(function(item) {
            formData[item.name] = item.value;
        });

        // 处理 switch 类型的 checkbox（未勾选时不会提交）
        var switchFields = ['need_review', 'enable_anonymous', 'enable_user_terminal', 'enable_like', 'enable_dislike'];
        switchFields.forEach(function(field) {
            var $input = $('input[name="' + field + '"]');
            if ($input.length && $input[0].checked) {
                formData[field] = '1';
            } else {
                formData[field] = '0';
            }
        });

        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/comment/api/settings',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(formData),
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
                } else {
                    layer.msg(res.msg || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });

        return false;
    });

    // 嵌入代码生成器
    var loaderUrl = '{{ url("/apps/cmspro.comment/js/loader.js") }}';

    $('#generate-embed-code').on('click', function() {
        var targetType = $('#embed-target-type').val().trim();
        var targetId = $('#embed-target-id').val().trim();
        var container = $('#embed-container').val().trim() || '#cmspro-comment';

        if (!targetType) {
            layer.msg('请输入目标类型', { icon: 3 });
            return;
        }
        if (!targetId) {
            layer.msg('请输入目标ID', { icon: 3 });
            return;
        }

        var code = '<div id="' + container.replace('#', '') + '"></div>\n';
        code += '<script src="' + loaderUrl + '"\n';
        code += '  data-target-type="' + targetType + '"\n';
        code += '  data-target-id="' + targetId + '"\n';
        if (container !== '#cmspro-comment') {
            code += '  data-container="' + container + '"\n';
        }
        code += '><\/script>';

        $('#embed-code-output').val(code);
        $('#embed-code-wrapper').show();
    });

    // 复制嵌入代码
    $('#copy-embed-code').on('click', function() {
        var textarea = document.getElementById('embed-code-output');
        textarea.select();
        textarea.setSelectionRange(0, 99999);

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(textarea.value).then(function() {
                layer.msg('已复制到剪贴板', { icon: 1, time: 1500 });
            });
        } else {
            try {
                document.execCommand('copy');
                layer.msg('已复制到剪贴板', { icon: 1, time: 1500 });
            } catch (e) {
                layer.msg('复制失败，请手动复制', { icon: 2 });
            }
        }
    });
});
</script>
</body>
</html>
