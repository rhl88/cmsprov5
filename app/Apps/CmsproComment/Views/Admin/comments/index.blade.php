<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>评论管理</title>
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
                        <input type="text" name="target_type" placeholder="目标类型" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="0">待审核</option>
                            <option value="1">已通过</option>
                            <option value="2">已拒绝</option>
                            <option value="3">已隐藏</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="评论内容/作者" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="comment-query">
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
            <table id="comment-table" lay-filter="comment-table"></table>
        </div>
    </div>

    <script type="text/html" id="comment-toolbar">
        <button class="layui-btn layui-btn-normal layui-btn-sm" lay-event="embedCode">
            <i class="fa fa-code"></i> 嵌入代码
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    @verbatim
    <script type="text/html" id="comment-status-tpl">
        {{# if(d.status === 0){ }}
            <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 1){ }}
            <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else if(d.status === 2){ }}
            <span class="layui-badge layui-bg-red">已拒绝</span>
        {{# } else if(d.status === 3){ }}
            <span class="layui-badge layui-bg-gray">已隐藏</span>
        {{# } }}
    </script>

    <script type="text/html" id="comment-mark-tpl">
        {{# if(d.is_top == 1){ }}
            <span class="layui-badge layui-bg-red">置顶</span>
        {{# } }}
        {{# if(d.is_pinned == 1){ }}
            <span class="layui-badge layui-bg-blue">精选</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="comment-bar">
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

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '目标', field: 'target_type', align: 'center', width: 120, templet: function(d) {
            return d.target_type + ':' + d.target_id;
        }},
        { title: '作者', field: 'author_name', align: 'center', width: 100 },
        { title: '内容', field: 'content', minWidth: 200 },
        { title: '点赞', field: 'like_count', align: 'center', width: 70 },
        { title: '回复', field: 'reply_count', align: 'center', width: 70 },
        { title: '标记', field: 'is_top', align: 'center', width: 100, templet: '#comment-mark-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#comment-status-tpl' },
        { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
        { title: '操作', toolbar: '#comment-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#comment-table',
        url: '/admin/cmspro/comment/api/comments',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#comment-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports']
    });

    form.on('submit(comment-query)', function(data) {
        table.reload('comment-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(comment-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('comment-table');
        } else if (obj.event === 'batchRemove') {
            window.batchRemove(obj);
        } else if (obj.event === 'embedCode') {
            window.showEmbedCode('', '');
        }
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            var menuItems = [];
            if (obj.data.status === 0) {
                menuItems.push({ title: '审核通过', id: 'approve' });
                menuItems.push({ title: '拒绝', id: 'reject' });
            }
            if (obj.data.status === 1) {
                menuItems.push({ title: '隐藏', id: 'hide' });
            }
            if (obj.data.status === 2) {
                menuItems.push({ title: '审核通过', id: 'approve' });
            }
            menuItems.push({ title: obj.data.is_top ? '取消置顶' : '置顶', id: 'top' });
            menuItems.push({ title: obj.data.is_pinned ? '取消精选' : '精选', id: 'pinned' });
            menuItems.push({ title: '嵌入代码', id: 'embed' });
            menuItems.push({ title: '查看详情', id: 'detail' });
            menuItems.push({ title: '删除', id: 'del' });

            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: menuItems,
                click: function(menudata) {
                    if (menudata.id === 'approve') {
                        window.auditComment(obj, 'approved');
                    } else if (menudata.id === 'reject') {
                        window.auditComment(obj, 'rejected');
                    } else if (menudata.id === 'hide') {
                        window.auditComment(obj, 'hidden');
                    } else if (menudata.id === 'top') {
                        window.toggleAction(obj, 'top');
                    } else if (menudata.id === 'pinned') {
                        window.toggleAction(obj, 'pinned');
                    } else if (menudata.id === 'embed') {
                        window.showEmbedCode(obj.data.target_type, obj.data.target_id);
                    } else if (menudata.id === 'detail') {
                        window.viewDetail(obj);
                    } else if (menudata.id === 'del') {
                        window.remove(obj);
                    }
                }
            });
        }
    });

    // 查看评论详情
    window.viewDetail = function(obj) {
        var loading = layer.load();
        $.get('/admin/cmspro/comment/api/comments/' + obj.data.id, function(res) {
            layer.close(loading);
            if (res.code !== 0 || !res.data) {
                layer.msg(res.msg || '获取评论详情失败', { icon: 2 });
                return;
            }
            var c = res.data;
            var statusText = ['待审核', '已通过', '已拒绝', '已隐藏'][c.status] || '未知';
            var html = '<div style="padding:20px 30px;">';
            html += '<table class="layui-table" lay-skin="nob">';
            html += '<tr><td style="width:100px;font-weight:bold;">ID</td><td>' + c.id + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">目标</td><td>' + c.target_type + ':' + c.target_id + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">作者</td><td>' + (c.author_name || '匿名') + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">内容</td><td style="white-space:pre-wrap;">' + escapeHtml(c.content) + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">点赞/点踩</td><td>' + c.like_count + ' / ' + c.dislike_count + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">回复数</td><td>' + c.reply_count + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">状态</td><td>' + statusText + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">IP</td><td>' + (c.ip || '-') + '</td></tr>';
            html += '<tr><td style="font-weight:bold;">创建时间</td><td>' + c.create_time + '</td></tr>';
            html += '</table>';
            html += '</div>';

            layer.open({
                type: 1,
                title: '评论详情',
                area: ['600px', '450px'],
                content: html,
                btn: ['关闭']
            });
        });
    };

    // 审核评论
    window.auditComment = function(obj, status) {
        var statusText = { approved: '审核通过', rejected: '拒绝', hidden: '隐藏' }[status];
        layer.confirm('确定要' + statusText + '该评论？', { icon: 3, title: '操作提示' }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/comment/api/comments/' + obj.data.id + '/audit',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: status }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('操作成功', { icon: 1, time: 1000 }, function() {
                            table.reload('comment-table');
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

    // 切换置顶/精选
    window.toggleAction = function(obj, action) {
        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/comment/api/comments/' + obj.data.id + '/' + action,
            type: 'PUT',
            dataType: 'json',
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('操作成功', { icon: 1, time: 1000 }, function() {
                        table.reload('comment-table');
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

    // 删除评论
    window.remove = function(obj) {
        layer.confirm('确定要删除该评论？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/comment/api/comments/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('comment-table');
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

    // 批量删除
    window.batchRemove = function(obj) {
        var checkData = table.checkStatus('comment-table').data;
        if (checkData.length === 0) {
            layer.msg('未选中数据', { icon: 3, time: 1000 });
            return false;
        }
        var ids = checkData.map(function(item) { return item.id; });
        layer.confirm('确定要删除选中的 ' + ids.length + ' 条评论？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/comment/api/comments/batch-delete',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('comment-table');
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

    // HTML 转义工具
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // 显示嵌入代码弹窗
    var loaderUrl = '{{ url("/apps/cmspro.comment/js/loader.js") }}';

    window.showEmbedCode = function(targetType, targetId) {
        var html = '<div style="padding:20px 30px;">';
        html += '<form class="layui-form" lay-filter="embedForm">';
        html += '<div class="layui-form-item"><label class="layui-form-label">目标类型</label><div class="layui-input-block"><input type="text" id="embed-target-type" value="' + escapeHtml(targetType) + '" class="layui-input" placeholder="如 Content、Topic、Page"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">目标ID</label><div class="layui-input-block"><input type="number" id="embed-target-id" value="' + escapeHtml(String(targetId)) + '" class="layui-input" placeholder="目标对象的ID"></div></div>';
        html += '</form>';
        html += '<div class="layui-form-item" style="margin-top:10px;"><label class="layui-form-label">嵌入代码</label><div class="layui-input-block"><textarea id="embed-code-output" class="layui-textarea" style="height:100px;font-family:monospace;font-size:13px;" readonly></textarea></div></div>';
        html += '</div>';

        layer.open({
            type: 1,
            title: '生成评论框嵌入代码',
            area: ['650px', '380px'],
            content: html,
            btn: ['生成代码', '复制代码', '关闭'],
            success: function(layero) {
                // 自动生成代码
                generateEmbedCode();

                // 输入变化时自动更新
                layero.find('#embed-target-type, #embed-target-id').on('input', function() {
                    generateEmbedCode();
                });
            },
            btn1: function(index) {
                generateEmbedCode();
                return false;
            },
            btn2: function(index) {
                var textarea = document.getElementById('embed-code-output');
                if (textarea) {
                    textarea.select();
                    textarea.setSelectionRange(0, 99999);
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(textarea.value).then(function() {
                            layer.msg('已复制到剪贴板', { icon: 1, time: 1500 });
                        });
                    } else {
                        try {
                            document.execCommand('copy');
                            layer.msg('已复制到剪贴板', { icon: 1, time: 1500 });
                        } catch (e) {
                            layer.msg('复制失败，请手动复制', { icon: 2 });
                        }
                    }
                }
                return false;
            }
        });

        function generateEmbedCode() {
            var type = document.getElementById('embed-target-type').value.trim();
            var id = document.getElementById('embed-target-id').value.trim();
            var output = document.getElementById('embed-code-output');
            if (!output) return;

            if (!type || !id) {
                output.value = '<!-- 请填写目标类型和目标ID -->';
                return;
            }

            var code = '<div id="cmspro-comment"></div>\n';
            code += '<script src="' + loaderUrl + '"\n';
            code += '  data-target-type="' + type + '"\n';
            code += '  data-target-id="' + id + '"\n';
            code += '><\/script>';

            output.value = code;
        }
    };
});
</script>
</body>
</html>
