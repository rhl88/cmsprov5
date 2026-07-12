<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>帖子管理</title>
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
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="category_id" id="filter-category">
                            <option value="">全部版块</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="pending">待审核</option>
                            <option value="approved">已通过</option>
                            <option value="hidden">已隐藏</option>
                            <option value="closed">已关闭</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="标题/作者" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="topic-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="topic-table" lay-filter="topic-table"></table>
        </div>
    </div>

    <script type="text/html" id="topic-toolbar">
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    @verbatim
    <script type="text/html" id="topic-status-tpl">
        {{# if(d.status === 'pending'){ }}
            <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 'approved'){ }}
            <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else if(d.status === 'hidden'){ }}
            <span class="layui-badge layui-bg-gray">已隐藏</span>
        {{# } else if(d.status === 'closed'){ }}
            <span class="layui-badge">已关闭</span>
        {{# } }}
    </script>

    <script type="text/html" id="topic-top-tpl">
        {{# if(d.is_top == 1){ }}
            <span class="layui-badge layui-bg-red">置顶</span>
        {{# } }}
        {{# if(d.is_essence == 1){ }}
            <span class="layui-badge layui-bg-blue">精华</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="topic-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var dropdown = layui.dropdown;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 加载版块筛选选项
    $.get('/admin/cmspro/forum/api/categories', { limit: 200 }, function(res) {
        if (res.code === 0 && res.data) {
            var items = res.data || [];
            var $select = $('#filter-category');
            $.each(items, function(i, item) {
                $select.append('<option value="' + item.id + '">' + item.name + '</option>');
            });
            form.render('select');
        }
    });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '标题', field: 'title'},
        { title: '版块', field: 'category_name', align: 'center', width: 120 },
        { title: '作者', field: 'author_name', align: 'center', width: 100 },
        { title: '回复', field: 'reply_count', align: 'center', width: 70 },
        { title: '浏览', field: 'view_count', align: 'center', width: 70 },
        { title: '标记', field: 'is_top', align: 'center',  templet: '#topic-top-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#topic-status-tpl' },
        { title: '创建时间', field: 'created_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#topic-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#topic-table',
        url: '/admin/cmspro/forum/api/topics',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#topic-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],

    });

    form.on('submit(topic-query)', function(data) {
        table.reload('topic-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(topic-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('topic-table');
        } else if (obj.event === 'batchRemove') {
            window.batchRemove(obj);
        }
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            var menuItems = [];
            menuItems.push({ title: '编辑', id: 'edit' });
            if (obj.data.status === 'pending') {
                menuItems.push({ title: '审核通过', id: 'approve' });
            }
            if (obj.data.status === 'approved') {
                menuItems.push({ title: '隐藏', id: 'hide' });
            }
            menuItems.push({ title: obj.data.is_top ? '取消置顶' : '置顶', id: 'top' });
            menuItems.push({ title: obj.data.is_essence ? '取消精华' : '加精', id: 'essence' });
            menuItems.push({ title: obj.data.status === 'closed' ? '开启' : '关闭', id: 'close' });
            menuItems.push({ title: '删除', id: 'del' });

            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: menuItems,
                click: function(menudata) {
                    if (menudata.id === 'edit') {
                        window.editTopic(obj);
                    } else if (menudata.id === 'approve') {
                        window.auditTopic(obj, 'approved');
                    } else if (menudata.id === 'hide') {
                        window.auditTopic(obj, 'hidden');
                    } else if (menudata.id === 'top') {
                        window.toggleAction(obj, 'top');
                    } else if (menudata.id === 'essence') {
                        window.toggleAction(obj, 'essence');
                    } else if (menudata.id === 'close') {
                        window.toggleAction(obj, 'close');
                    } else if (menudata.id === 'del') {
                        window.remove(obj);
                    }
                }
            });
        }
    });

    // HTML 转义工具
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // 编辑帖子弹窗
    window.editTopic = function(obj) {
        var topicId = obj.data.id;
        var loading = layer.load();
        $.get('/admin/cmspro/forum/api/topics/' + topicId, function(res) {
            layer.close(loading);
            if (res.code !== 0 || !res.data) {
                layer.msg(res.msg || '获取帖子失败', { icon: 2 });
                return;
            }
            var topic = res.data;

            // 构建编辑表单
            var html = '<form class="layui-form" lay-filter="editTopicForm" style="padding:20px 30px 0;">';
            html += '<div class="layui-form-item"><label class="layui-form-label">标题</label><div class="layui-input-block"><input type="text" name="title" value="' + escapeHtml(topic.title) + '" class="layui-input" lay-verify="required" placeholder="帖子标题"></div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">版块</label><div class="layui-input-block"><select name="category_id" id="edit-category" lay-verify="required" lay-filter="edit-category"><option value="">请选择版块</option></select></div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">分类</label><div class="layui-input-block"><select name="classification_id" id="edit-classification"><option value="">请选择分类</option></select></div></div>';
            html += '<div class="layui-form-item"><label class="layui-form-label">标签</label><div class="layui-input-block"><input type="text" name="tag_names" value="' + escapeHtml(topic.tag_names || '') + '" class="layui-input" placeholder="多个标签用逗号分隔"></div></div>';
            html += '<div class="layui-form-item layui-form-text"><label class="layui-form-label">内容</label><div class="layui-input-block"><textarea name="content" class="layui-textarea" style="height:250px;" lay-verify="required" placeholder="帖子内容">' + escapeHtml(topic.content) + '</textarea></div></div>';
            html += '</form>';

            layer.open({
                type: 1,
                title: '编辑帖子',
                area: ['700px', '600px'],
                content: html,
                btn: ['保存', '取消'],
                success: function(layero, index) {
                    // 加载版块选项
                    $.get('/admin/cmspro/forum/api/categories', { limit: 200 }, function(catRes) {
                        if (catRes.code === 0 && catRes.data) {
                            var $catSelect = $('#edit-category');
                            // API 返回树形结构，递归渲染下拉选项
                            function renderCatOptions(nodes, depth) {
                                var result = '';
                                (nodes || []).forEach(function(cat) {
                                    var prefix = '';
                                    for (var i = 0; i < depth; i++) prefix += '\u3000';
                                    if (depth > 0) prefix += '└ ';
                                    var selected = (cat.id == topic.category_id) ? ' selected' : '';
                                    result += '<option value="' + cat.id + '"' + selected + '>' + prefix + escapeHtml(cat.name) + '</option>';
                                    if (cat.children && cat.children.length > 0) {
                                        result += renderCatOptions(cat.children, depth + 1);
                                    }
                                });
                                return result;
                            }
                            $catSelect.append(renderCatOptions(catRes.data, 0));
                            form.render('select');

                            // 加载当前版块的分类选项
                            loadClassifications(topic.category_id, topic.classification_id);
                        }
                    });

                    // 版块切换时重新加载分类
                    form.on('select(edit-category)', function(data) {
                        loadClassifications(data.value, null);
                    });
                },
                yes: function(index) {
                    var formData = {};
                    $(layero).find('form').serializeArray().forEach(function(item) {
                        formData[item.name] = item.value;
                    });
                    var saveLoading = layer.load();
                    $.ajax({
                        url: '/admin/cmspro/forum/api/topics/' + topicId,
                        type: 'PUT',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(formData),
                        success: function(res) {
                            layer.close(saveLoading);
                            if (res.code === 0) {
                                layer.close(index);
                                layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('topic-table');
                                });
                            } else {
                                layer.msg(res.msg || '更新失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layer.close(saveLoading);
                            layer.msg('请求失败', { icon: 2 });
                        }
                    });
                }
            });
        });

        // 加载分类选项
        function loadClassifications(categoryId, currentClassificationId) {
            var $clsSelect = $('#edit-classification');
            $clsSelect.html('<option value="">请选择分类</option>');
            if (!categoryId) {
                form.render('select');
                return;
            }
            $.get('/admin/cmspro/forum/api/classifications', { category_id: categoryId }, function(clsRes) {
                if (clsRes.code === 0 && clsRes.data) {
                    (clsRes.data || []).forEach(function(cls) {
                        var selected = (cls.id == currentClassificationId) ? ' selected' : '';
                        $clsSelect.append('<option value="' + cls.id + '"' + selected + '>' + escapeHtml(cls.name) + '</option>');
                    });
                }
                form.render('select');
            });
        }
    };

    window.auditTopic = function(obj, status) {
        var statusText = status === 'approved' ? '审核通过' : '隐藏';
        layer.confirm('确定要' + statusText + '该帖子？', { icon: 3, title: '操作提示' }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/topics/' + obj.data.id + '/audit',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: status }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('操作成功', { icon: 1, time: 1000 }, function() {
                            table.reload('topic-table');
                        });
                    } else {
                        layer.msg(res.msg || '操作失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };

    window.toggleAction = function(obj, action) {
        var actionMap = { top: 'top', essence: 'essence', close: 'close' };
        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/forum/api/topics/' + obj.data.id + '/' + actionMap[action],
            type: 'PUT',
            dataType: 'json',
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('操作成功', { icon: 1, time: 1000 }, function() {
                        table.reload('topic-table');
                    });
                } else {
                    layer.msg(res.msg || '操作失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
    };

    window.remove = function(obj) {
        layer.confirm('确定要删除该帖子？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/topics/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('topic-table');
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

    window.batchRemove = function(obj) {
        var checkData = table.checkStatus('topic-table').data;
        if (checkData.length === 0) {
            layer.msg('未选中数据', { icon: 3, time: 1000 });
            return false;
        }
        var ids = checkData.map(function(item) { return item.id; });
        layer.confirm('确定要删除选中的 ' + ids.length + ' 个帖子？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/topics/batch-delete',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('topic-table');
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
