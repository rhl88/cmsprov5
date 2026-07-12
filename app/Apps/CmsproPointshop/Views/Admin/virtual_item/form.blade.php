<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>添加虚拟内容</title>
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
            <form class="layui-form" lay-filter="virtualForm">
                <div class="layui-form-item">
                    <label class="layui-form-label">商品</label>
                    <div class="layui-input-block">
                        <select name="goods_id" id="goods_id" lay-verify="required" lay-search="">
                            <option value="">请搜索选择商品</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">类型</label>
                    <div class="layui-input-block">
                        <select name="item_type" id="item_type" lay-verify="required">
                            <option value="">请选择类型</option>
                            <option value="2">卡密</option>
                            <option value="3">文本</option>
                            <option value="4">链接</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">内容</label>
                    <div class="layui-input-block">
                        <textarea name="content" lay-verify="required" placeholder="请输入虚拟内容" class="layui-textarea" style="height:120px"></textarea>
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

    // 加载商品下拉（仅卡密/文本/链接类型），支持搜索
    $.get('/admin/cmspro/pointshop/api/goods', { goods_type: '2,3,4', page_size: 999 }, function(r) {
        if (r.code === 0 && r.data) {
            var items = r.data.items || r.data || [];
            var h = '<option value="">请搜索选择商品</option>';
            items.forEach(function(item) {
                h += '<option value="' + item.id + '" data-type="' + item.goods_type + '">' + item.name + '</option>';
            });
            $('#goods_id').html(h);
            form.render('select');
        }
    });

    // 选择商品时自动填充类型
    form.on('select(goods_id)', function(data) {
        var selectedOption = $(data.elem).find('option:selected');
        var type = selectedOption.data('type');
        if (type) {
            $('#item_type').val(type);
            form.render('select');
        }
    });

    form.on('submit(submitForm)', function(d) {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/cmspro/pointshop/api/virtual-items',
            method: 'POST',
            data: d.field,
            dataType: 'json',
            success: function(r) {
                layer.close(loadIdx);
                if (r.code === 0) {
                    layer.msg(r.message || '添加成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('virtual-table');
                    }, 1000);
                } else {
                    layer.msg(r.message || '添加失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
