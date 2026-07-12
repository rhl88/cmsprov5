<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分规则编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <form class="layui-form" lay-filter="ruleForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">规则名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" placeholder="请输入规则名称，如：发帖奖励" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">事件代码</label>
                    <div class="layui-input-block">
                        <input type="text" name="event" id="event" lay-verify="required" placeholder="请输入事件代码，如：topic.create" class="layui-input">
                        <div class="layui-form-mid layui-word-aux" style="margin-left:10px">格式：模块.操作，如 topic.create、reply.create</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">积分类型</label>
                    <div class="layui-input-block">
                        <select name="points_type_id" id="points_type_id" lay-verify="required">
                            <option value="">请选择积分类型</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">积分变动</label>
                    <div class="layui-input-block">
                        <input type="number" name="amount" lay-verify="required" placeholder="正数增加，负数扣减" class="layui-input">
                        <div class="layui-form-mid layui-word-aux" style="margin-left:10px">正数=增加，负数=扣减</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">每日上限</label>
                    <div class="layui-input-block">
                        <input type="number" name="daily_limit" value="0" min="0" class="layui-input">
                        <div class="layui-form-mid layui-word-aux" style="margin-left:10px">0=不限</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">触发间隔</label>
                    <div class="layui-input-block">
                        <input type="number" name="interval_seconds" value="0" min="0" class="layui-input">
                        <div class="layui-form-mid layui-word-aux" style="margin-left:10px">秒，0=不限</div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">描述</label>
                    <div class="layui-input-block">
                        <input type="text" name="description" placeholder="请输入规则描述" class="layui-input">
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
                <div class="layui-form-item" style="text-align:center;margin-top:30px">
                    <button type="button" class="layui-btn" lay-submit lay-filter="submitForm">保存</button>
                    <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                </div>
            </form>
        </div>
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

    // 加载积分类型下拉
    $.get('/admin/points/api/types/all', function(r) {
        if (r.code === 0 && r.data) {
            var html = '<option value="">请选择积分类型</option>';
            r.data.forEach(function(item) {
                html += '<option value="' + item.id + '">' + item.name + '（' + item.code + '）</option>';
            });
            $('#points_type_id').html(html);

            // 编辑模式下回填数据
            if (editId) {
                loadRuleData();
            } else {
                form.render('select');
            }
        }
    });

    function loadRuleData() {
        $.get('/admin/points/api/rules/' + editId, function(r) {
            if (r.code === 0 && r.data) {
                form.val('ruleForm', r.data);
                $('#event').attr('readonly', true).addClass('layui-disabled');
                form.render('select');
            }
        });
    }

    form.on('submit(submitForm)', function(d) {
        var url = editId ? '/admin/points/api/rules/' + editId : '/admin/points/api/rules';
        var method = editId ? 'PUT' : 'POST';
        $.ajax({
            url: url,
            method: method,
            data: d.field,
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.message || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('rule-table');
                    }, 1000);
                } else {
                    layer.msg(r.message || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
