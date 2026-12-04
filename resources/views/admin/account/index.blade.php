<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>个人中心</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    /* 固定底部按钮栏布局：内容区滚动、按钮栏固定右下（《应用视图规范》3.2） */
    html, body { height: 100%; margin: 0; overflow: hidden; }
    .pear-container { height: 100vh; box-sizing: border-box; padding: 10px; }
    .account-card { height: 100%; display: flex; flex-direction: column; overflow: hidden; }
    .account-card > .layui-card-body { flex: 1; overflow: hidden; padding: 0; }
    .account-form { height: 100%; display: flex; flex-direction: column; }
    .form-content { flex: 1; min-height: 0; overflow-y: auto; padding: 15px; }
    /* 覆盖 pear layout.css 中 .bottom / .button-container 的 absolute 定位，避免按钮浮到顶部 */
    .account-form > .bottom { position: static; width: auto; height: 60px; line-height: normal; flex-shrink: 0; background: #fff; border-top: 1px solid #e6e6e6; display: flex; justify-content: flex-end; padding-right: 15px; }
    .account-form > .bottom .button-container { position: static; right: auto; display: inline-flex; }
    .account-form > .bottom .button-container button { margin-left: 10px; }
    /* 头像上传 */
    .avatar-area { text-align: center; padding: 20px 10px; }
    .avatar-wrap { position: relative; display: inline-block; width: 120px; height: 120px; cursor: pointer; }
    .avatar-wrap img { display: block; width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
    .avatar-mask { position: absolute; left: 0; top: 0; width: 100%; height: 100%; border-radius: 50%; background: rgba(0, 0, 0, .45); color: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0; transition: opacity .2s; }
    .avatar-wrap:hover .avatar-mask { opacity: 1; }
    .avatar-mask .layui-icon { font-size: 22px; margin-bottom: 4px; }
    .avatar-tip { margin-top: 10px; font-size: 12px; color: #999; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card account-card">
        <div class="layui-card-header">个人信息</div>
        <div class="layui-card-body">
            <form class="layui-form account-form" id="accountForm">
                <div class="form-content">
                    <div class="layui-row">
                        <div class="layui-col-md3 avatar-area">
                            <div class="avatar-wrap" id="avatarWrap" title="点击更换头像">
                                <img src="{{ auth()->user()->avatar ?: asset('Admin/images/avatar.png') }}" alt="头像" id="avatarImg">
                                <div class="avatar-mask">
                                    <i class="layui-icon layui-icon-upload"></i>
                                    <span>更换头像</span>
                                </div>
                            </div>
                            <input type="file" id="avatarFile" accept="image/*" style="display: none;">
                            <div class="avatar-tip">点击头像可更换头像</div>
                        </div>
                        <div class="layui-col-md9">
                            <div class="layui-form-item">
                                <label class="layui-form-label">用户名</label>
                                <div class="layui-input-block">
                                    <input type="text" name="username" value="{{ auth()->user()->username }}" class="layui-input" disabled>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">姓名</label>
                                <div class="layui-input-block">
                                    <input type="text" name="name" value="{{ auth()->user()->name }}" lay-verify="required" lay-reqText="姓名不能为空" placeholder="请输入姓名" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">邮箱</label>
                                <div class="layui-input-block">
                                    <input type="text" name="email" value="{{ auth()->user()->email }}" placeholder="请输入邮箱" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">手机号</label>
                                <div class="layui-input-block">
                                    <input type="text" name="phone" value="{{ auth()->user()->phone }}" placeholder="请输入手机号" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- 固定底部按钮栏：与滚动内容区 .form-content 同级 --}}
                <div class="bottom">
                    <div class="button-container" style=" padding: 8px; ">
                        <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                            <i class="layui-icon layui-icon-ok"></i> 保存
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('CmsProUi/component/cmspro-image/cmspro-image.js') }}?v=1.1.0"></script>
<script>
    layui.use(['form', 'jquery'], function() {
        var form = layui.form;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            statusCode: {
                401: function() {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                }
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

        // 保存个人信息（个人中心专属接口，不走用户管理权限）
        function submitProfile(field, successMsg) {
            $.ajax({
                url: '/api/admin/account/profile',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify(field),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg(successMsg || '保存成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                    }
                },
                error: function(xhr) {
                    layer.msg(resolveError(xhr, '保存失败'), { icon: 2, time: 1500 });
                }
            });
        }

        form.on('submit(save)', function(data) {
            submitProfile(data.field);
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
                    url: '/api/admin/account/avatar',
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
    'currentAvatar' => auth()->user()->avatar,
    'uploadInput' => '#avatarFile',
    'saveUrl' => '/api/admin/account/profile',
])
</body>
</html>
