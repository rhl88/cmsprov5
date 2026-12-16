<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>标签表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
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
    .layui-form {
        height: 100%;
    }
    /* 内容区：总高度减去底部按钮栏高度，内容超出时自身滚动 */
    .layui-form > .layui-row {
        height: calc(100vh - 52px);
        overflow-y: auto;
        padding: 15px;
        margin: 0;
    }
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 95%; }
    /* 底部按钮栏：固定 52px 高度，始终贴底不参与滚动，按钮居右 */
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
</style>

<body>
    <form class="layui-form" action="">
        <input type="hidden" id="id" name="id" value="">
        <div class="layui-row">
            <div class="layui-form-item">
                <label class="layui-form-label">标签类型</label>
                <div class="layui-input-block">
                    <select id="type" name="type" lay-verify="required" lay-reqText="请选择标签类型">
                        <option value="channel">渠道</option>
                        <option value="recommend">推荐位</option>
                    </select>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">标签名称</label>
                <div class="layui-input-block">
                    <input type="text" id="name" name="name" lay-verify="required" lay-reqText="标签名称不能为空" placeholder="请输入标签名称" class="layui-input" autocomplete="off">
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">说明</label>
                <div class="layui-input-block">
                    <textarea id="description" name="description" placeholder="标签说明（可选）" class="layui-textarea"></textarea>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">状态</label>
                <div class="layui-input-block">
                    <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="正常|禁用" checked>
                </div>
            </div>
            <div class="layui-form-item">
                <label class="layui-form-label">排序</label>
                <div class="layui-input-block">
                    <input type="number" id="sort" name="sort" value="0" placeholder="数字越小越靠前" class="layui-input" autocomplete="off">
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

            var search = new URLSearchParams(window.location.search);
            var editId = search.get('id');
            var isEdit = !!editId;

            // 新增时按列表页当前 Tab 预选类型
            if (!isEdit) {
                var presetType = search.get('type');
                if (presetType === 'channel' || presetType === 'recommend') {
                    $('#type').val(presetType);
                }
                form.render('select');
            }

            if (isEdit) {
                $.ajax({
                    url: '/api/admin/content-tags/' + editId,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#type').val(d.type);
                            $('#name').val(d.name);
                            $('#description').val(d.description || '');
                            $('#sort').val(d.sort || 0);
                            $('#status').prop('checked', d.status == 1);
                            form.render();
                        } else {
                            layer.msg(res.message || '数据加载失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            }

            form.on('submit(save)', function(data) {
                var formData = data.field;
                delete formData.id;
                formData.status = formData.status === 'on' ? 1 : 0;

                var url = isEdit ? '/api/admin/content-tags/' + editId : '/api/admin/content-tags';
                var method = isEdit ? 'PUT' : 'POST';

                $.ajax({
                    url: url,
                    type: method,
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(formData),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                parent.location.reload();
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function(xhr) {
                        var message = '请求失败';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        layer.msg(message, { icon: 2, time: 1500 });
                    }
                });
                return false;
            });
        });
    </script>
</body>
</html>
