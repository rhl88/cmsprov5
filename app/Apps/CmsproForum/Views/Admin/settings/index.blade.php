<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>论坛设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .settings-group-title { font-size: 15px; font-weight: 600; color: #1e293b; padding: 12px 0 8px; border-bottom: 1px solid #f1f5f9; margin-bottom: 16px; }
        .settings-group-title i { margin-right: 6px; color: #2563eb; }
        .layui-form-label { width: 140px; }
        .layui-input-block { margin-left: 170px; }
        .layui-form-item .layui-input-inline { width: 200px; }
        .banned-words-textarea { min-height: 120px; }
    </style>
</head>
<body>
<div class="pear-container">
    <form class="layui-form" lay-filter="settings-form">

        {{-- 显示设置 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-eye"></i> 显示设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">首页每页条数</label>
                    <div class="layui-input-block">
                        <input type="number" name="home_topics_per_page" value="{{ $configs['home_topics_per_page'] ?? 20 }}" min="5" max="100" class="layui-input" style="width:120px;">
                        <div class="layui-form-mid layui-word-aux">首页帖子列表每页显示条数</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">帖子列表每页条数</label>
                    <div class="layui-input-block">
                        <input type="number" name="topics_per_page" value="{{ $configs['topics_per_page'] ?? 20 }}" min="5" max="100" class="layui-input" style="width:120px;">
                        <div class="layui-form-mid layui-word-aux">版块帖子列表每页显示条数</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">回帖每页条数</label>
                    <div class="layui-input-block">
                        <input type="number" name="replies_per_page" value="{{ $configs['replies_per_page'] ?? 15 }}" min="5" max="100" class="layui-input" style="width:120px;">
                        <div class="layui-form-mid layui-word-aux">帖子详情页回复每页显示条数</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">楼中楼每页条数</label>
                    <div class="layui-input-block">
                        <input type="number" name="sub_replies_per_page" value="{{ $configs['sub_replies_per_page'] ?? 10 }}" min="3" max="50" class="layui-input" style="width:120px;">
                        <div class="layui-form-mid layui-word-aux">回复内嵌回复默认显示条数，超出Ajax分页</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 审核设置 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-check-circle"></i> 审核设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">发帖审核</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="topic_review" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['topic_review'] ?? false) ? 'checked' : '' }}>
                        <div class="layui-form-mid layui-word-aux">开启后新帖需审核后才能显示</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">回帖审核</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="reply_review" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['reply_review'] ?? false) ? 'checked' : '' }}>
                        <div class="layui-form-mid layui-word-aux">开启后回复需审核后才能显示</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 防灌水设置 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-shield"></i> 防灌水设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">最小操作间隔</label>
                    <div class="layui-input-block">
                        <input type="number" name="flood_interval" value="{{ $configs['flood_interval'] ?? 30 }}" min="0" max="300" class="layui-input" style="width:120px;">
                        <div class="layui-form-mid layui-word-aux">秒，两次发帖/回复的最小间隔，0表示不限</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">每小时最大数</label>
                    <div class="layui-input-block">
                        <input type="number" name="flood_max_per_hour" value="{{ $configs['flood_max_per_hour'] ?? 10 }}" min="0" max="200" class="layui-input" style="width:120px;">
                        <div class="layui-form-mid layui-word-aux">每小时最大发帖/回复数，0表示不限</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 违禁词管理 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-filter"></i> 违禁词管理</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">违禁词列表</label>
                    <div class="layui-input-block">
                        <textarea name="banned_words" class="layui-textarea banned-words-textarea" placeholder="每行一个违禁词，发布时自动替换为 ***">{{ $configs['banned_words'] ?? '' }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- 论坛信息 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-info-circle"></i> 论坛信息</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">论坛名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="forum_title" value="{{ $configs['forum_title'] ?? '社区论坛' }}" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">论坛描述</label>
                    <div class="layui-input-block">
                        <textarea name="forum_description" class="layui-textarea">{{ $configs['forum_description'] ?? '' }}</textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">论坛关键词</label>
                    <div class="layui-input-block">
                        <input type="text" name="forum_keywords" value="{{ $configs['forum_keywords'] ?? '' }}" class="layui-input" placeholder="多个关键词用逗号分隔">
                    </div>
                </div>
            </div>
        </div>

        {{-- 访问设置 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-globe"></i> 访问设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">访问模式</label>
                    <div class="layui-input-block">
                        <select name="access_mode">
                            <option value="path" {{ ($configs['access_mode'] ?? 'path') === 'path' ? 'selected' : '' }}>路径前缀</option>
                            <option value="domain" {{ ($configs['access_mode'] ?? 'path') === 'domain' ? 'selected' : '' }}>域名绑定</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">绑定域名</label>
                    <div class="layui-input-block">
                        <input type="text" name="access_domain" value="{{ $configs['access_domain'] ?? '' }}" class="layui-input" placeholder="多个域名用逗号分隔，仅域名绑定模式有效">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">路径前缀</label>
                    <div class="layui-input-block">
                        <input type="text" name="access_path" value="{{ $configs['access_path'] ?? 'forum' }}" class="layui-input" placeholder="如 forum，仅路径前缀模式有效">
                    </div>
                </div>
            </div>
        </div>

        {{-- 其他设置 --}}
        <div class="layui-card">
            <div class="layui-card-header"><i class="fa fa-cog"></i> 其他设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">允许悬赏</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="allow_reward" lay-skin="switch" lay-text="允许|禁止" {{ ($configs['allow_reward'] ?? true) ? 'checked' : '' }}>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">积分功能</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="points_enabled" lay-skin="switch" lay-text="开启|关闭" {{ ($configs['points_enabled'] ?? true) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
        </div>

        {{-- 提交按钮 --}}
        <div style="padding: 20px 0; text-align: center;">
            <button type="button" class="layui-btn layui-btn-lg" id="save-settings"><i class="layui-icon layui-icon-ok"></i> 保存设置</button>
        </div>
    </form>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'common'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    form.render();

    // 开关字段名映射（checkbox 值为 "on" 需转为 boolean）
    var switchFields = ['topic_review', 'reply_review', 'allow_reward', 'points_enabled'];

    $('#save-settings').on('click', function() {
        var formData = {};
        // 收集所有输入框和文本域
        $('.layui-form input[type="text"], .layui-form input[type="number"], .layui-form textarea, .layui-form select').each(function() {
            var name = $(this).attr('name');
            if (name) {
                formData[name] = $(this).val();
            }
        });
        // 收集开关
        switchFields.forEach(function(field) {
            var checked = $('input[name="' + field + '"]').is(':checked');
            formData[field] = checked ? '1' : '0';
        });

        var loadIdx = layer.load(2);
        $.ajax({
            url: '/admin/cmspro/forum/api/settings',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify(formData),
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
                } else {
                    layer.msg(res.msg || '保存失败', { icon: 2 });
                }
            },
            error: function(xhr) {
                layer.close(loadIdx);
                if (xhr.status === 401) {
                    layer.msg('登录已过期，请刷新页面', { icon: 2 });
                } else {
                    layer.msg('网络错误，请重试', { icon: 2 });
                }
            }
        });
    });
});
</script>
</body>
</html>
