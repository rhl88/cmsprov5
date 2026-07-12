<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>等级管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="level-table" lay-filter="level-table"></table>
        </div>
    </div>

    <script type="text/html" id="level-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 添加等级
        </button>
    </script>

    @verbatim
    <script type="text/html" id="level-color-tpl">
        <span style="display:inline-block;width:30px;height:18px;border-radius:3px;background:{{ d.color }};vertical-align:middle;border:1px solid #e0e0e0"></span>
        <span style="vertical-align:middle;margin-left:5px">{{ d.color }}</span>
    </script>
    @endverbatim

    <script type="text/html" id="level-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
            <a class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del">删除</a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'common'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var API_URL = '/admin/cmspro/diandian/api/levels';

    var cols = [[
        { title: '等级ID', field: 'id', align: 'center', width: 90, sort: true },
        { title: '名称', field: 'name', align: 'center', minWidth: 120 },
        { title: '缩放', field: 'scale', align: 'center', width: 90 },
        { title: '分数', field: 'score', align: 'center', width: 100 },
        { title: '产出', field: 'output', align: 'center', width: 100 },
        { title: '跳级概率', field: 'skip_probability', align: 'center', width: 110 },
        { title: '颜色', field: 'color', align: 'center', width: 140, templet: '#level-color-tpl' },
        { title: '操作', toolbar: '#level-bar', align: 'center', width: 140, fixed: 'right' }
    ]];

    table.render({
        elem: '#level-table',
        url: API_URL,
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#level-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports']
    });

    table.on('toolbar(level-table)', function(obj) {
        if (obj.event === 'add') {
            window.openLevelForm();
        } else if (obj.event === 'refresh') {
            table.reload('level-table');
        }
    });

    table.on('tool(level-table)', function(obj) {
        if (obj.event === 'edit') {
            window.openLevelForm(obj.data);
        } else if (obj.event === 'del') {
            window.removeLevel(obj);
        }
    });

    window.openLevelForm = function(editData) {
        var isEdit = !!editData;
        var title = isEdit ? '编辑等级' : '添加等级';
        var d = editData || {};

        layer.open({
            type: 1,
            title: title,
            area: ['480px', '480px'],
            content: '<div style="padding:20px">' +
                '<form class="layui-form" lay-filter="levelForm">' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">名称</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="text" name="name" lay-verify="required" placeholder="请输入等级名称" class="layui-input" value="' + (d.name || '') + '">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">缩放</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="scale" step="0.1" lay-verify="required" placeholder="请输入缩放值" class="layui-input" value="' + (d.scale !== undefined ? d.scale : '') + '">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">分数</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="score" lay-verify="required" placeholder="请输入分数" class="layui-input" value="' + (d.score !== undefined ? d.score : '') + '">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">产出</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="output" lay-verify="required" placeholder="请输入产出" class="layui-input" value="' + (d.output !== undefined ? d.output : '') + '">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">跳级概率</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="skip_probability" step="0.01" min="0" max="1" lay-verify="required" placeholder="0~1之间" class="layui-input" value="' + (d.skip_probability !== undefined ? d.skip_probability : '') + '">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">颜色</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="text" name="color" id="colorPicker" lay-verify="required" placeholder="请选择颜色" class="layui-input" value="' + (d.color || '#1e9fff') + '" style="display:inline-block;width:calc(100% - 50px)">' +
                        '<input type="color" id="nativeColorPicker" value="' + (d.color || '#1e9fff') + '" style="width:40px;height:38px;padding:2px;border:1px solid #e0e0e0;cursor:pointer;vertical-align:top">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px">' +
                    '<button type="button" class="layui-btn" lay-submit lay-filter="levelSubmit">提交</button>' +
                    '<button type="button" class="layui-btn layui-btn-primary" onclick="layer.closeAll()">取消</button>' +
                '</div>' +
                '</form></div>',
            success: function(layero, index) {
                // 原生颜色选择器联动
                layero.find('#nativeColorPicker').on('input', function() {
                    layero.find('#colorPicker').val(this.value);
                });
                layero.find('#colorPicker').on('input', function() {
                    layero.find('#nativeColorPicker').val(this.value);
                });

                layui.form.render(null, 'levelForm');
                layui.form.on('submit(levelSubmit)', function(formData) {
                    var loading = layer.load();
                    var ajaxOpts = {
                        dataType: 'json',
                        success: function(r) {
                            layer.close(loading);
                            if (r.code === 0) {
                                layer.msg(isEdit ? '保存成功' : '添加成功', { icon: 1, time: 1000 });
                                layer.close(index);
                                table.reload('level-table');
                            } else {
                                layer.msg(r.msg || '操作失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layer.close(loading);
                            layer.msg('请求失败', { icon: 2 });
                        }
                    };

                    if (isEdit) {
                        ajaxOpts.url = API_URL + '/' + d.id;
                        ajaxOpts.type = 'PUT';
                        ajaxOpts.contentType = 'application/json';
                        ajaxOpts.data = JSON.stringify(formData.field);
                    } else {
                        ajaxOpts.url = API_URL;
                        ajaxOpts.type = 'POST';
                        ajaxOpts.data = formData.field;
                    }
                    $.ajax(ajaxOpts);
                    return false;
                });
            }
        });
    };

    window.removeLevel = function(obj) {
        layer.confirm('确定要删除该等级？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: API_URL + '/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('level-table');
                        });
                    } else {
                        layer.msg(res.msg || '删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };
});
</script>
</body>
</html>
