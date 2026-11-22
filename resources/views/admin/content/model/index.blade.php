<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>模型管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="model-table" lay-filter="model-table"></table>
        </div>
    </div>

    <script type="text/html" id="model-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增模型
        </button>
        <button class="layui-btn layui-btn-sm layui-btn-normal" lay-event="import">
            <i class="layui-icon layui-icon-upload"></i> 导入模型
        </button>
    </script>

    <script type="text/html" id="model-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="model-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="正常|禁用" lay-filter="model-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'dropdown', 'upload'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;
        var upload = layui.upload;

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

        var cols = [[
            { type: 'checkbox', fixed: 'left' },
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '名称', field: 'name', minWidth: 120, templet: function(d) {
                var html = d.name;
                if (d.is_default == 1) {
                    html += ' <span class="layui-badge layui-bg-orange" style="font-size:10px;">默认</span>';
                }
                return html;
            }},
            { title: '别名', field: 'alias', align: 'center', width: 120 },
            { title: '扩展表名', field: 'table_name', align: 'center', width: 160 },
            { title: '字段数', field: 'fields_count', align: 'center', width: 80 },
            { title: '分类数', field: 'categories_count', align: 'center', width: 80 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#model-status-tpl' },
            { title: '排序', field: 'sort', align: 'center', width: 80 },
            { title: '操作', toolbar: '#model-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#model-table',
            url: '/api/admin/content-models',
            request: { pageName: 'page', limitName: 'per_page' },
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#model-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('switch(model-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/api/admin/content-models/' + id + '/status',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('状态更新成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                        $(obj.elem).prop('checked', !obj.elem.checked);
                        form.render();
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            });
        });

        table.on('toolbar(model-table)', function(obj) {
            if (obj.event === 'add') {
                window.add();
            } else if (obj.event === 'import') {
                window.showImport(null);
            } else if (obj.event === 'refresh') {
                table.reload('model-table');
            }
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                var menuData = [
                    { title: '编辑', id: 'edit' },
                    { title: '设计', id: 'design' },
                    { title: '导出', id: 'export' },
                    { title: '导入（覆盖更新）', id: 'import' }
                ];
                if (obj.data.is_default != 1) {
                    menuData.push({ title: '删除', id: 'del' });
                }
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: menuData,
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            window.edit(obj);
                        } else if (menudata.id === 'design') {
                            window.design(obj);
                        } else if (menudata.id === 'export') {
                            window.exportModel(obj);
                        } else if (menudata.id === 'import') {
                            window.showImport(obj);
                        } else if (menudata.id === 'del') {
                            window.remove(obj);
                        }
                    }
                });
            }
        });

        window.add = function() {
            layer.open({
                type: 2,
                title: '新增模型',
                shade: 0.1,
                area: ['550px', '440px'],
                content: '/admin/content-model/form'
            });
        };

        window.edit = function(obj) {
            layer.open({
                type: 2,
                title: '编辑模型：' + obj.data.name,
                shade: 0.1,
                area: ['550px', '440px'],
                content: '/admin/content-model/form?id=' + obj.data.id
            });
        };

        window.design = function(obj) {
            layer.open({
                type: 2,
                title: '模型设计：' + obj.data.name,
                shade: 0.1,
                area: ['96%', '96%'],
                maxmin: true,
                content: '/admin/content-model/design/' + obj.data.id
            });
        };

        window.exportModel = function(obj) {
            var link = document.createElement('a');
            link.href = '/api/admin/content-models/' + obj.data.id + '/export';
            link.download = 'content_model_' + obj.data.alias + '.json';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        };

        // 导入模型：obj 为空时新建模型，传入行数据时按字段标识覆盖更新该模型
        window.showImport = function(obj) {
            var isMerge = !!obj;
            var submitUrl = isMerge
                ? '/api/admin/content-models/' + obj.data.id + '/import'
                : '/api/admin/content-models/import';
            var tip = isMerge
                ? '将按字段标识更新「' + obj.data.name + '」已有字段，并新增缺失字段，不会删除现有字段。'
                : '导入后将创建一个新模型；若模型别名已存在，请填写自定义别名后重试。';
            var html = '<div style="padding:20px;">'
                + '<div class="layui-form-item">'
                + '<label class="layui-form-label" style="width:90px;">模型文件</label>'
                + '<div class="layui-input-block" style="margin-left:120px;">'
                + '<button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="importFileBtn">'
                + '<i class="layui-icon layui-icon-upload"></i> 选择模型文件'
                + '</button>'
                + '<div id="importFileInfo" style="font-size:12px;color:#999;margin-top:6px;line-height:20px;">请选择导出的模型 JSON 文件</div>'
                + '</div>'
                + '</div>'
                + (isMerge ? '' : '<div class="layui-form-item">'
                    + '<label class="layui-form-label" style="width:90px;">模型别名</label>'
                    + '<div class="layui-input-block" style="margin-left:120px;">'
                    + '<input type="text" id="importAlias" class="layui-input" placeholder="默认使用文件中的别名，冲突时可自定义" autocomplete="off">'
                    + '</div>'
                    + '</div>')
                + '<div class="layui-form-item">'
                + '<div class="layui-input-block" style="margin-left:120px;color:#999;font-size:12px;line-height:20px;">' + tip + '</div>'
                + '</div>'
                + '</div>';

            layer.open({
                type: 1,
                title: isMerge ? '导入模型（覆盖更新）：' + obj.data.name : '导入模型',
                area: ['540px', 'auto'],
                shade: 0.1,
                content: html,
                btn: ['开始导入', '取消'],
                success: function(layero) {
                    // 使用 layui upload 渲染文件选择，仅取文件内容做预检，提交仍由弹窗确认按钮完成
                    layero.data('importFile', null);
                    upload.render({
                        elem: '#importFileBtn',
                        auto: false,
                        accept: 'file',
                        exts: 'json',
                        choose: function(uploadObj) {
                            var file = uploadObj.files && uploadObj.files[0];
                            var $info = layero.find('#importFileInfo');
                            if (!file) {
                                layero.data('importFile', null);
                                $info.css('color', '#999').text('请选择导出的模型 JSON 文件');
                                return;
                            }
                            layero.data('importFile', file);
                            $info.css('color', '#999').text('已选择：' + file.name);
                            var reader = new FileReader();
                            reader.onload = function(e) {
                                var payload = null;
                                try {
                                    payload = JSON.parse(e.target.result);
                                } catch (err) {
                                    payload = null;
                                }
                                var model = payload && payload.model;
                                if (!model || !model.name || !model.alias || !Array.isArray(payload.fields)) {
                                    $info.css('color', '#ff5722').text('文件内容不是有效的模型配置文件');
                                    return;
                                }
                                $info.css('color', '#16b777').text('模型：' + model.name + '（' + model.alias + '），字段 ' + payload.fields.length + ' 个');
                                var $alias = layero.find('#importAlias');
                                if ($alias.length && $.trim($alias.val()) === '') {
                                    $alias.val(model.alias);
                                }
                            };
                            reader.readAsText(file, 'utf-8');
                        }
                    });
                },
                yes: function(index, layero) {
                    var file = layero.data('importFile');
                    if (!file) {
                        layer.msg('请先选择模型文件', { icon: 2, time: 1500 });
                        return;
                    }

                    var formData = new FormData();
                    formData.append('file', file);
                    var $alias = layero.find('#importAlias');
                    if ($alias.length) {
                        formData.append('alias', $.trim($alias.val()));
                    }

                    var loading = layer.load();
                    $.ajax({
                        url: submitUrl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        dataType: 'json',
                        success: function(res) {
                            layer.close(loading);
                            if (res.code === 0) {
                                layer.close(index);
                                layer.msg('导入成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('model-table');
                                });
                            } else {
                                layer.msg(res.message || '导入失败', { icon: 2, time: 2500 });
                            }
                        },
                        error: function(xhr) {
                            layer.close(loading);
                            var message = '导入失败';
                            if (xhr.responseJSON) {
                                message = xhr.responseJSON.message || message;
                            }
                            layer.msg(message, { icon: 2, time: 2500 });
                        }
                    });
                }
            });
        };

        window.remove = function(obj) {
            layer.confirm('确定要删除该模型？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/content-models/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('model-table');
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1000 });
                    }
                });
            });
        };
    });
</script>
</body>
</html>
