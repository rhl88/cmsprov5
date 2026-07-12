<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分类型编辑</title>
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
        .form-scroll {
            height: calc(100vh - 52px);
            overflow-y: auto;
            padding: 15px;
        }
        .form-scroll .layui-card {
            margin: 0;
            box-shadow: none;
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
<div class="form-scroll">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="typeForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" placeholder="请输入类型名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">编码</label>
                    <div class="layui-input-block">
                        <input type="text" name="code" id="code" lay-verify="required" placeholder="请输入类型编码" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">单位</label>
                    <div class="layui-input-block">
                        <input type="text" name="unit" placeholder="请输入单位，如：分、点" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">排序</label>
                    <div class="layui-input-block">
                        <input type="number" name="sort" value="0" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="bottom">
    <div class="button-container">
        <button type="button" class="layui-btn" id="submitBtn">保存</button>
        <button type="button" class="layui-btn layui-btn-primary" id="resetBtn">重置</button>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function() {
    var $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var form = layui.form;
    var layer = layui.layer;
    var editId = new URLSearchParams(window.location.search).get('id');

    if (editId) {
        $.get('/admin/points/api/types/' + editId, function(r) {
            if (r.code === 0 && r.data) {
                form.val('typeForm', r.data);
                $('#code').attr('readonly', true).addClass('layui-disabled');
                form.render();
            }
        });
    }

    $('#submitBtn').on('click', function() {
        var data = form.val('typeForm');
        var url = editId ? '/admin/points/api/types/' + editId : '/admin/points/api/types';
        var method = editId ? 'PUT' : 'POST';
        if (!data.name || !data.code) {
            layer.msg('请填写完整信息', { icon: 2 });
            return;
        }
        data.status = data.status ? 1 : 0;
        $.ajax({
            url: url,
            method: method,
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.message || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('type-table');
                    }, 1000);
                } else {
                    layer.msg(r.message || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    $('#resetBtn').on('click', function() {
        form.val('typeForm', { id: '', name: '', code: '', unit: '', sort: 0, status: 1 });
        form.render();
    });
});
</script>
</body>
</html>
