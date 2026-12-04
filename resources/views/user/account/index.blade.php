<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>账号管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .layui-form-label {
        padding: 9px 4px;
        width: unset;
    }
    .layui-input, .layui-textarea {
        width: 98%;
    }
    .avatar-area {
        text-align: center;
        padding: 20px 10px;
    }
    .avatar-wrap {
        position: relative;
        display: inline-block;
        width: 120px;
        height: 120px;
        cursor: pointer;
    }
    .avatar-wrap img {
        display: block;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }
    .avatar-mask {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: rgba(0, 0, 0, .45);
        color: #fff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity .2s;
    }
    .avatar-wrap:hover .avatar-mask {
        opacity: 1;
    }
    .avatar-mask .layui-icon {
        font-size: 22px;
        margin-bottom: 4px;
    }
    .avatar-tip {
        margin-top: 10px;
        font-size: 12px;
        color: #999;
    }
    /* layui 默认 tab 内容区无左右内边距，此处补齐使表单留白正常 */
    .layui-tab-content {
        padding: 15px 20px;
    }
</style>
</head>
<body>
<div class="pear-container" style="padding: 10px;">
    {{-- 账号页以 Tab 形式组织：默认展示「个人信息」，应用可通过扩展位追加选项卡 --}}
    <div class="layui-tab layui-tab-card" lay-filter="userAccountTab">
        <ul class="layui-tab-title">
            <li class="layui-this">个人信息</li>
            {{-- 应用扩展位：账号页 Tab 标题，供应用注入附加选项卡（如统一登录应用的「账号绑定」） --}}
            @stack('user_account_tab_titles')
        </ul>
        <div class="layui-tab-content">
            <div class="layui-tab-item layui-show">
                <div class="layui-row">
                    <div class="layui-col-md3 avatar-area">
                        <div class="avatar-wrap" id="avatarWrap" title="点击更换头像">
                            <img src="{{ auth('web')->user()->avatar ?: asset('Admin/images/avatar.png') }}" alt="头像" id="avatarImg">
                            <div class="avatar-mask">
                                <i class="layui-icon layui-icon-upload"></i>
                                <span>更换头像</span>
                            </div>
                        </div>
                        <input type="file" id="avatarFile" accept="image/*" style="display: none;">
                        <div class="avatar-tip">点击头像可更换头像</div>
                    </div>
                    <div class="layui-col-md9">
                        <form class="layui-form" id="accountForm" action="">
                            <div class="layui-form-item">
                                <label class="layui-form-label">用户名</label>
                                <div class="layui-input-block">
                                    <input type="text" name="username" value="{{ auth('web')->user()->username }}" class="layui-input" disabled>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">昵称</label>
                                <div class="layui-input-block">
                                    <input type="text" name="nickname" value="{{ auth('web')->user()->nickname ?? '' }}" lay-verify="required" lay-reqText="昵称不能为空" placeholder="请输入昵称" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">邮箱</label>
                                <div class="layui-input-block">
                                    <input type="text" name="email" value="{{ auth('web')->user()->email ?? '' }}" placeholder="请输入邮箱" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">手机号</label>
                                <div class="layui-input-block">
                                    <input type="text" name="phone" value="{{ auth('web')->user()->phone ?? '' }}" placeholder="请输入手机号" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">性别</label>
                                <div class="layui-input-block">
                                    <input type="radio" name="gender" value="0" title="未知" {{ (auth('web')->user()->gender->value ?? 0) == 0 ? 'checked' : '' }}>
                                    <input type="radio" name="gender" value="1" title="男" {{ (auth('web')->user()->gender->value ?? 0) == 1 ? 'checked' : '' }}>
                                    <input type="radio" name="gender" value="2" title="女" {{ (auth('web')->user()->gender->value ?? 0) == 2 ? 'checked' : '' }}>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">签名</label>
                                <div class="layui-input-block">
                                    <textarea name="signature" placeholder="请输入个性签名" class="layui-textarea">{{ auth('web')->user()->signature ?? '' }}</textarea>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                                    <i class="layui-icon layui-icon-ok"></i> 保存
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            {{-- 应用扩展位：账号页 Tab 内容，与 user_account_tab_titles 一一对应 --}}
            @stack('user_account_tab_contents')
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('CmsProUi/component/cmspro-image/cmspro-image.js') }}?v=1.1.0"></script>
<script>
    layui.use(['form', 'jquery', 'element'], function() {
        var form = layui.form;
        var $ = layui.jquery;
        // 渲染 Tab（标题可由应用扩展位动态注入）
        layui.element.render('tab');

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        // 解析 HTTP 错误响应（含 422 字段级校验错误），提取可读提示
        function resolveError(xhr, fallback) {
            var res = xhr.responseJSON;
            if (res) {
                if (res.data && typeof res.data === 'object') {
                    var fieldErrors = [];
                    for (var field in res.data) {
                        if (Array.isArray(res.data[field])) {
                            fieldErrors = fieldErrors.concat(res.data[field]);
                        } else if (typeof res.data[field] === 'string') {
                            fieldErrors.push(res.data[field]);
                        }
                    }
                    if (fieldErrors.length > 0) {
                        return fieldErrors.join('；');
                    }
                }
                if (res.message) {
                    return res.message;
                }
            }
            return fallback;
        }

        form.on('submit(save)', function(data) {
            $.ajax({
                url: '/api/user/profile',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify(data.field),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                    }
                },
                error: function(xhr) {
                    layer.msg(resolveError(xhr, '请求失败'), { icon: 2, time: 1500 });
                }
            });
            return false;
        });

        // 点击头像打开「更换头像」弹窗（预设头像库 + 上传入口，见 partials.avatar-picker-modal）
        // 上传入口在弹窗图案网格首位，触发下方隐藏文件域，沿用原有上传接口与回显逻辑
        $('#avatarFile').on('change', function() {
            var file = this.files[0];
            this.value = '';
            if (!file) return;
            if (file.type.indexOf('image/') !== 0) {
                layer.msg('请选择图片文件', { icon: 2, time: 1500 });
                return;
            }

            var loadIndex = layer.load(2);

            // 超过 500KB 才压缩（转 WebP）；组件缺失、不支持或无收益时上传原文件
            var ready = (typeof CmsProImage !== 'undefined' && file.size > 500 * 1024)
                ? CmsProImage.compress(file, { quality: 0.75, minBytes: 500 * 1024 }).then(function(result) {
                    return (result && result.file) || file;
                }).catch(function() {
                    return file;
                })
                : Promise.resolve(file);

            ready.then(function(target) {
                var formData = new FormData();
                formData.append('file', target);
                $.ajax({
                    url: '/api/user/avatar',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        layer.close(loadIndex);
                        if (res.code === 0 && res.data && res.data.url) {
                            // 展示加时间戳防缓存，入库为相对路径
                            $('#avatarImg').attr('src', res.data.url + '?t=' + Date.now());
                            layer.msg(res.message || '头像已更新', { icon: 1, time: 1000 });
                        } else {
                            layer.msg(res.message || '上传失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function(xhr) {
                        layer.close(loadIndex);
                        layer.msg(resolveError(xhr, '上传失败'), { icon: 2, time: 1500 });
                    }
                });
            });
        });
    });
</script>
{{-- 框架内置「更换头像」弹窗：预设头像库 + 上传入口（点击 #avatarWrap 弹出） --}}
@include('partials.avatar-picker-modal', [
    'currentAvatar' => auth('web')->user()->avatar,
    'uploadInput' => '#avatarFile',
    'saveUrl' => '/api/user/profile',
])
{{-- 应用扩展位：账号页脚本区，供应用注入附加脚本（如统一登录应用的账号绑定中心组件） --}}
@stack('user_account_scripts')
</body>
</html>
