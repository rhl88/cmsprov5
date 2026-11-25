<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>渠道推荐</title>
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
        {{-- Tab 区分标签类型：全部 / 渠道 / 推荐位，切换时带 type 参数重载表格 --}}
        <div class="layui-tab layui-tab-card" lay-filter="TagType" style="margin-bottom:0;">
            <ul class="layui-tab-title">
                <li lay-id="" class="layui-this">全部</li>
                <li lay-id="channel">渠道</li>
                <li lay-id="recommend">推荐位</li>
            </ul>
        </div>
        <div class="layui-card-body">
            <table id="tag-table" lay-filter="tag-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="tag-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增标签
        </button>
    </script>

    <script type="text/html" id="tag-type-tpl">
        {{# if(d.type === 'channel'){ }}
        <span class="layui-badge layui-bg-blue">渠道</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-orange">推荐位</span>
        {{# } }}
    </script>

    <script type="text/html" id="tag-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="正常|禁用" lay-filter="tag-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>

    <script type="text/html" id="tag-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="edit">编辑</a>
            <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
        </div>
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'element'], function() {
        var table = layui.table;
        var form = layui.form;
        var element = layui.element;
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

        // 当前 Tab 对应的标签类型，空串为全部
        var currentType = '';

        var inst = table.render({
            elem: '#tag-table',
            url: '/api/admin/content-tags',
            request: { pageName: 'page', limitName: 'per_page' },
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
                { title: '类型', field: 'type', align: 'center', width: 100, templet: '#tag-type-tpl' },
                { title: '名称', field: 'name', minWidth: 140 },
                { title: '说明', field: 'description', minWidth: 180, templet: function(d) {
                    return d.description || '<span style="color:#bbb">-</span>';
                }},
                { title: '排序', field: 'sort', align: 'center', width: 80 },
                { title: '状态', field: 'status', align: 'center', width: 100, templet: '#tag-status-tpl' },
                { title: '操作', toolbar: '#tag-bar', align: 'center', width: 130, fixed: 'right' }
            ]],
            skin: false,
            toolbar: '#tag-toolbar',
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
            },
            done: function() {
                form.render('checkbox');
            }
        });

        // Tab 切换：按类型重载表格，默认为全部
        element.on('tab(TagType)', function() {
            currentType = this.getAttribute('lay-id') || '';
            var url = '/api/admin/content-tags';
            if (currentType !== '') {
                url += '?type=' + currentType;
            }
            inst.reload({ url: url, page: { curr: 1 } });
        });

        form.on('switch(tag-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/api/admin/content-tags/' + id + '/status',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('状态更新成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        $(obj.elem).prop('checked', !obj.elem.checked);
                        form.render('checkbox');
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render('checkbox');
                }
            });
        });

        table.on('toolbar(tag-table)', function(obj) {
            if (obj.event === 'add') {
                window.openForm(null);
            } else if (obj.event === 'refresh') {
                table.reload('tag-table');
            }
        });

        table.on('tool(tag-table)', function(obj) {
            if (obj.event === 'edit') {
                window.openForm(obj.data);
            } else if (obj.event === 'del') {
                window.removeTag(obj.data);
            }
        });

        // 新增/编辑弹窗：新增时预选当前 Tab 对应的类型
        window.openForm = function(row) {
            var isEdit = !!row;
            layer.open({
                type: 2,
                title: isEdit ? '编辑标签：' + row.name : '新增标签',
                shade: 0.1,
                area: ['480px', isEdit ? '420px' : '400px'],
                content: '/admin/content-tag/form' + (isEdit ? '?id=' + row.id : (currentType ? '?type=' + currentType : ''))
            });
        };

        window.removeTag = function(row) {
            layer.confirm('确定要删除标签「' + row.name + '」？', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/content-tags/' + row.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('tag-table');
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        };
    });
</script>
</body>
</html>
