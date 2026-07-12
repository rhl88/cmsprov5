<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>授权表单</title>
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
    </style>
</head>
<body>
    <form class="layui-form" lay-filter="authorizeForm">
        <input type="hidden" name="id" value="0">

        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label"><span style="color:red;">*</span> 用户ID</label>
                            <div class="layui-input-block">
                                <input type="number" name="user_id" lay-verify="required" lay-reqtext="请输入用户ID" placeholder="请输入用户ID" class="layui-input" autocomplete="off" min="1">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">等级</label>
                            <div class="layui-input-block">
                                <input type="number" name="level" value="0" placeholder="0-99" class="layui-input" autocomplete="off" min="0" max="99">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">密钥</label>
                            <div class="layui-input-block" style="display:flex;align-items:center;gap:8px;">
                                <input type="text" name="secret_key" placeholder="新建时留空将自动生成" class="layui-input" autocomplete="off" style="flex:1;">
                                <button type="button" class="layui-btn layui-btn-normal" id="btnGenKey"><i class="fa fa-key"></i> 生成</button>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">到期时间</label>
                            <div class="layui-input-block">
                                <input type="text" name="end_time" id="end_time" placeholder="留空表示永久有效" class="layui-input" autocomplete="off" readonly>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">Win机器码</label>
                            <div class="layui-input-block">
                                <input type="text" name="win_machine" placeholder="选填，绑定 Windows 机器" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">Linux机器码</label>
                            <div class="layui-input-block">
                                <input type="text" name="linux_machine" placeholder="选填，绑定 Linux 机器" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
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
    layui.use(['form', 'jquery', 'layer', 'laydate'], function(){
        var form = layui.form,
            $ = layui.jquery,
            layer = layui.layer,
            laydate = layui.laydate;

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function(){
                    layer.msg('登录已过期，请重新登录', {icon:2, time:1500}, function(){
                        top.location.href = '/admin/login';
                    });
                }
            }
        });

        var id = parseInt('{{ $id }}') || 0;

        laydate.render({
            elem: '#end_time',
            type: 'datetime',
            format: 'yyyy-MM-dd HH:mm:ss',
            trigger: 'click'
        });

        function fillForm(auth){
            form.val('authorizeForm', {
                id: auth.id,
                user_id: auth.user_id,
                level: auth.level,
                secret_key: auth.secret_key,
                end_time: auth.end_time,
                win_machine: auth.win_machine,
                linux_machine: auth.linux_machine,
                status: auth.status === 1
            });
            form.render();
        }

        if (id > 0) {
            $.get('/admin/cmspro/flow/authorizes/list', { page: 1, page_size: 9999 }, function(res){
                if (res.code === 0 && res.data && res.data.list) {
                    var auth = res.data.list.find(function(x){ return x.id === id; });
                    if (auth) {
                        fillForm(auth);
                    } else {
                        layer.msg('未找到该授权记录', { icon: 2 });
                    }
                } else {
                    layer.msg(res.message || '加载失败', { icon: 2 });
                }
            });
        }

        $('#btnGenKey').click(function(){
            $.post('/admin/cmspro/flow/authorizes/generate-key', function(res){
                if (res.code === 0) {
                    $('input[name="secret_key"]').val(res.data.secret_key);
                    layer.msg('密钥已生成', { icon: 1, time: 800 });
                } else {
                    layer.msg(res.message || '生成失败', { icon: 2 });
                }
            });
        });

        form.on('submit(save)', function(data){
            var postData = data.field;
            postData.status = (postData.status === 'on' || postData.status === '1') ? 1 : 0;
            postData.id = id;

            $.post('/admin/cmspro/flow/authorizes/save', postData, function(res){
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1000 }, function(){
                        parent.layer.closeAll('iframe');
                        if (parent.loadAuthorizeData) {
                            parent.loadAuthorizeData();
                        }
                    });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            });
            return false;
        });
    });
    </script>
</body>
</html>
