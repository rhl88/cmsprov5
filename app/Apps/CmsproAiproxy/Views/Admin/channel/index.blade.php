<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>渠道管理</title>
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
            <form class="layui-form" lay-filter="channelFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">供应商</label>
                        <div class="layui-input-inline" style="width:150px;">
                            <select name="provider">
                                <option value="">全部供应商</option>
                                <option value="dashscope">DashScope</option>
                                <option value="zhipu">智谱</option>
                                <option value="deepseek">DeepSeek</option>
                                <option value="yi">零一万物</option>
                                <option value="groq">Groq</option>
                                <option value="together">Together</option>
                                <option value="openrouter">OpenRouter</option>
                                <option value="gemini">Gemini</option>
                                <option value="custom">自定义</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="1">启用</option>
                                <option value="0">禁用</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="channel-table" lay-filter="channel-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="channel-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增渠道</button>
</script>

<script type="text/html" id="channel-status-tpl">
@verbatim
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" {{ d.status == 1 ? 'checked' : '' }} />
@endverbatim
</script>

<script type="text/html" id="channel-api-key-tpl">
@verbatim
    {{# if(d.api_key){ }}<span title="{{ d.api_key }}">{{ d.api_key }}</span>
    {{# } else { }}<span style="color:#999;">未配置</span>
    {{# } }}
@endverbatim
</script>

<script type="text/html" id="channel-bar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="test">测试</a>
    {{# if(d.status === 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="disable">禁用</a>
    {{# } else { }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="enable">启用</a>
    {{# } }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    function escapeHtml(text) {
        return String(text || '').replace(/[&<>"']/g, function(s) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[s];
        });
    }

    function openModelsLayer(channelId, channelName, models) {
        var items = Array.isArray(models) ? models : [];
        // 并行加载分类列表和已映射模型
        var categories = [];
        var usedModels = {};  // modelName → { category, mappingIds }
        var pending = 2;

        function buildContent() {
            var html = '<div class="layui-form" lay-filter="modelMapForm" style="padding:15px;height:520px;overflow:auto;">';
            if (!items.length) {
                html += '<div style="color:#999;">未获取到可用模型</div>';
            } else {
                html += '<table class="layui-table" style="margin:0;" id="modelsListTable">';
                html += '<colgroup><col width="40%"><col width="30%"><col></colgroup>';
                html += '<thead><tr>';
                html += '<th class="model-sort-th" data-col="name" style="cursor:pointer;">模型名称 <i class="layui-icon layui-icon-sort" style="font-size:14px;"></i></th>';
                html += '<th class="model-sort-th" data-col="category" style="cursor:pointer;">映射分类 <i class="layui-icon layui-icon-sort" style="font-size:14px;"></i></th>';
                html += '<th>操作</th>';
                html += '</tr></thead><tbody>';
                items.forEach(function(item) {
                    var modelName = item.name || '';
                    var mapped = usedModels[modelName];
                    html += '<tr data-model="' + escapeHtml(modelName) + '">';
                    html += '<td style="word-break:break-all;" data-sort-name="' + escapeHtml(modelName.toLowerCase()) + '">' + escapeHtml(modelName) + '</td>';
                    if (mapped) {
                        html += '<td data-sort-cat="' + escapeHtml(mapped.category.toLowerCase()) + '"><span class="layui-badge layui-bg-green">' + escapeHtml(mapped.category) + '</span></td>';
                        html += '<td><button class="layui-btn layui-btn-xs layui-btn-danger btn-quick-unmap" data-model="' + escapeHtml(modelName) + '">删除</button></td>';
                    } else {
                        html += '<td data-sort-cat=""><select name="cat_' + escapeHtml(modelName) + '" lay-search data-model="' + escapeHtml(modelName) + '">';
                        html += '<option value="">选择分类</option>';
                        categories.forEach(function(cat) {
                            html += '<option value="' + cat.id + '">' + escapeHtml(cat.name) + ' (' + escapeHtml(cat.alias) + ')</option>';
                        });
                        html += '</select></td>';
                        html += '<td><button class="layui-btn layui-btn-xs layui-btn-normal btn-quick-map" data-model="' + escapeHtml(modelName) + '">映射</button></td>';
                    }
                    html += '</tr>';
                });
                html += '</tbody></table>';
            }
            html += '</div>';
            return html;
        }

        function renderLayer() {
            layer.open({
                type: 1,
                title: '可用模型 - ' + escapeHtml(channelName) + '（共' + items.length + '个，已映射' + Object.keys(usedModels).length + '个）',
                area: ['720px', '600px'],
                shadeClose: true,
                content: buildContent(),
                success: function(layero) {
                    form.render('select', 'modelMapForm');
                    var $layer = layero[0];

                    // 列头排序
                    var sortCol = '', sortDir = '';
                    $layer.querySelectorAll('.model-sort-th').forEach(function(th) {
                        th.addEventListener('click', function() {
                            var col = this.getAttribute('data-col');
                            if (sortCol === col) {
                                sortDir = sortDir === 'asc' ? 'desc' : 'asc';
                            } else {
                                sortCol = col;
                                sortDir = 'asc';
                            }
                            var tbody = $layer.querySelector('#modelsListTable tbody');
                            var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
                            rows.sort(function(a, b) {
                                var va, vb;
                                if (col === 'name') {
                                    va = a.querySelector('td[data-sort-name]').getAttribute('data-sort-name');
                                    vb = b.querySelector('td[data-sort-name]').getAttribute('data-sort-name');
                                } else {
                                    va = a.querySelector('td[data-sort-cat]').getAttribute('data-sort-cat');
                                    vb = b.querySelector('td[data-sort-cat]').getAttribute('data-sort-cat');
                                }
                                if (va < vb) return sortDir === 'asc' ? -1 : 1;
                                if (va > vb) return sortDir === 'asc' ? 1 : -1;
                                return 0;
                            });
                            rows.forEach(function(row) { tbody.appendChild(row); });
                            // 更新排序图标
                            $layer.querySelectorAll('.model-sort-th i').forEach(function(icon) {
                                icon.className = 'layui-icon layui-icon-sort';
                                icon.style.fontSize = '14px';
                            });
                            var icon = this.querySelector('i');
                            icon.className = sortDir === 'asc' ? 'layui-icon layui-icon-sort-asc' : 'layui-icon layui-icon-sort-desc';
                            icon.style.fontSize = '14px';
                        });
                    });

                    // 绑定映射按钮
                    function bindMap(btn) {
                        btn.addEventListener('click', function() {
                            var modelName = this.getAttribute('data-model');
                            var selectEl = $layer.querySelector('select[name="cat_' + modelName + '"]');
                            var categoryId = selectEl ? selectEl.value : '';
                            if (!categoryId) {
                                layer.msg('请先选择分类', {icon:0});
                                return;
                            }
                            var btnEl = this;
                            btnEl.disabled = true;
                            btnEl.innerText = '映射中...';
                            $.ajax({
                                url: '/admin/cmspro/aiproxy/api/mappings',
                                type: 'POST',
                                contentType: 'application/json',
                                data: JSON.stringify({
                                    category_id: parseInt(categoryId),
                                    channel_id: channelId,
                                    actual_model: modelName,
                                    status: 1
                                }),
                                success: function(r) {
                                    if (r.code === 0) {
                                        var catName = selectEl.options[selectEl.selectedIndex].text;
                                        var newId = r.data && r.data.id ? r.data.id : 0;
                                        var row = btnEl.closest('tr');
                                        row.children[1].innerHTML = '<span class="layui-badge layui-bg-green">' + escapeHtml(catName) + '</span>';
                                        row.children[2].innerHTML = '<button class="layui-btn layui-btn-xs layui-btn-danger btn-quick-unmap" data-model="' + escapeHtml(modelName) + '">删除</button>';
                                        usedModels[modelName] = { category: catName, mappingIds: [newId] };
                                        bindUnmap(row.querySelector('.btn-quick-unmap'));
                                        layer.msg('映射成功', {icon:1});
                                    } else {
                                        layer.msg(r.message || '映射失败', {icon:2});
                                        btnEl.disabled = false;
                                        btnEl.innerText = '映射';
                                    }
                                },
                                error: function() {
                                    layer.msg('请求失败', {icon:2});
                                    btnEl.disabled = false;
                                    btnEl.innerText = '映射';
                                }
                            });
                        });
                    }
                    // 绑定删除映射按钮
                    function bindUnmap(btn) {
                        btn.addEventListener('click', function() {
                            var modelName = this.getAttribute('data-model');
                            var info = usedModels[modelName];
                            if (!info || !info.mappingIds.length) return;
                            var btnEl = this;
                            btnEl.disabled = true;
                            btnEl.innerText = '删除中...';
                            var ids = info.mappingIds;
                            var done = 0;
                            ids.forEach(function(mid) {
                                $.ajax({
                                    url: '/admin/cmspro/aiproxy/api/mappings/' + mid,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(r) {
                                        done++;
                                        if (done === ids.length) {
                                            if (r.code === 0) {
                                                delete usedModels[modelName];
                                                var row = btnEl.closest('tr');
                                                var selHtml = '<select name="cat_' + escapeHtml(modelName) + '" lay-search data-model="' + escapeHtml(modelName) + '"><option value="">选择分类</option>';
                                                categories.forEach(function(cat) {
                                                    selHtml += '<option value="' + cat.id + '">' + escapeHtml(cat.name) + ' (' + escapeHtml(cat.alias) + ')</option>';
                                                });
                                                selHtml += '</select>';
                                                row.children[1].innerHTML = selHtml;
                                                row.children[2].innerHTML = '<button class="layui-btn layui-btn-xs layui-btn-normal btn-quick-map" data-model="' + escapeHtml(modelName) + '">映射</button>';
                                                form.render('select', 'modelMapForm');
                                                bindMap(row.querySelector('.btn-quick-map'));
                                                layer.msg('已删除映射', {icon:1});
                                            } else {
                                                btnEl.disabled = false;
                                                btnEl.innerText = '删除';
                                                layer.msg(r.message || '删除失败', {icon:2});
                                            }
                                        }
                                    },
                                    error: function() {
                                        done++;
                                        if (done === ids.length) {
                                            btnEl.disabled = false;
                                            btnEl.innerText = '删除';
                                            layer.msg('请求失败', {icon:2});
                                        }
                                    }
                                });
                            });
                        });
                    }

                    $layer.querySelectorAll('.btn-quick-map').forEach(bindMap);
                    $layer.querySelectorAll('.btn-quick-unmap').forEach(bindUnmap);
                }
            });
        }

        $.get('/admin/cmspro/aiproxy/api/categories/all', function(r) {
            if (r.code === 0 && r.data) { categories = r.data; }
            if (--pending === 0) renderLayer();
        });
        $.get('/admin/cmspro/aiproxy/api/mappings/channels/' + channelId + '/used-models', function(r) {
            if (r.code === 0 && r.data && r.data.models) {
                r.data.models.forEach(function(m) { usedModels[m.name] = { category: m.category, mappingIds: m.mapping_ids || [] }; });
            }
            if (--pending === 0) renderLayer();
        });
    }

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '渠道名称', field: 'name', minWidth: 120 },
        { title: '供应商', field: 'provider', width: 100 },
        { title: '分组', field: 'group_name', width: 90, align: 'center' },
        { title: '标签', field: 'tag', width: 100, align: 'center', templet: function(d) { return d.tag || '-'; } },
        { title: '上游协议', field: 'upstream_protocol', width: 110, templet: function(d) { return d.upstream_protocol || '跟随供应商'; } },
        { title: '备注', field: 'remark', minWidth: 120, templet: function(d) { return d.remark || '-'; } },
        { title: '映射数', field: 'mappings_count', align: 'center', width: 90, sort: true, event: 'viewMappings', templet: function(d) { return '<span style="cursor:pointer;color:#1E9FFF;">' + (d.mappings_count || 0) + '</span>'; } },
        { title: 'API地址', field: 'api_base', minWidth: 200 },
        { title: 'API密钥', field: 'api_key', width: 200, templet: '#channel-api-key-tpl' },
        { title: 'Keys', field: 'key_count', align: 'center', width: 70, templet: function(d) { return d.is_multi_key ? '<span class="layui-badge">' + (d.key_count||0) + '</span>' : '1'; } },
        { title: '策略', field: 'multi_key_mode', width: 80, align: 'center', templet: function(d) { return d.is_multi_key ? (d.multi_key_mode === 'random' ? '随机' : '轮询') : '-'; } },
        { title: '优先级', field: 'priority', align: 'center', width: 84, sort: true },
        { title: '超时(秒)', field: 'timeout', align: 'center', width: 90 },
        { title: '状态', field: 'status', align: 'center', width: 150, templet: function(d) {
            var html = '<input type="checkbox" name="status" value="' + d.id + '" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" ' + (d.status == 1 ? 'checked' : '') + ' />';
            if (d.circuit_state === 0) {
                html += '<br><span class="layui-badge layui-bg-red">熔断</span>';
            } else if (d.circuit_state === 1) {
                html += '<br><span class="layui-badge layui-bg-orange" style="background:#FFB800;">半开</span>';
            }
            return html;
        } },
        { title: '失败次数', field: 'consecutive_failures', align: 'center', width: 90, templet: function(d) { return d.consecutive_failures > 0 ? '<span style="color:#FF5722;">' + d.consecutive_failures + '</span>' : 0; } },
        { title: '操作', toolbar: '#channel-bar', align: 'center', width: 240, fixed: 'right' }
    ]];

    table.render({
        elem: '#channel-table',
        url: '/admin/cmspro/aiproxy/api/channels',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#channel-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('switch(channel-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/cmspro/aiproxy/api/channels/' + id + '/status',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
        });
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('channel-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(channel-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({ type:2, title:'新增渠道', shade:0.1, area:['680px','90%'], content:'/admin/cmspro/aiproxy/channels/form' });
        } else if (obj.event === 'refresh') {
            table.reload('channel-table');
        }
    });

    table.on('tool(channel-table)', function(obj) {
        if (obj.event === 'viewMappings') {
            var loadIdx = layer.load(1, {shade:[0.3, '#000']});
            $.get('/admin/cmspro/aiproxy/api/mappings', { channel_id: obj.data.id, limit: 200 }, function(r) {
                layer.close(loadIdx);
                if (r.code === 0 && r.data && r.data.items) {
                    var list = r.data.items;
                    var html = '<div style="padding:15px;max-height:420px;overflow:auto;">';
                    if (!list.length) {
                        html += '<div style="color:#999;">暂无映射</div>';
                    } else {
                        html += '<table class="layui-table" style="margin:0;">';
                        html += '<colgroup><col width="40%"><col width="25%"><col width="15%"><col></colgroup>';
                        html += '<thead><tr><th>实际模型</th><th>分类</th><th>优先级</th><th>操作</th></tr></thead><tbody>';
                        list.forEach(function(item) {
                            html += '<tr data-mapping-id="' + item.id + '">';
                            html += '<td style="word-break:break-all;">' + (item.actual_model || '-') + '</td>';
                            html += '<td>' + (item.category_name || '-') + '</td>';
                            html += '<td>' + (item.priority || 0) + '</td>';
                            html += '<td><a class="layui-btn layui-btn-xs layui-btn-danger btn-del-mapping" data-id="' + item.id + '">删除</a></td>';
                            html += '</tr>';
                        });
                        html += '</tbody></table>';
                    }
                    html += '</div>';
                    layer.open({
                        type: 1,
                        title: '映射列表 - ' + obj.data.name + '（共' + list.length + '条）',
                        area: ['640px', '480px'],
                        shadeClose: true,
                        content: html,
                        success: function(layero) {
                            layero[0].querySelectorAll('.btn-del-mapping').forEach(function(btn) {
                                btn.addEventListener('click', function() {
                                    var mid = this.getAttribute('data-id');
                                    var btnEl = this;
                                    layer.confirm('确定删除此映射？', {icon:3}, function(idx) {
                                        layer.close(idx);
                                        $.ajax({
                                            url: '/admin/cmspro/aiproxy/api/mappings/' + mid,
                                            type: 'DELETE',
                                            dataType: 'json',
                                            success: function(r) {
                                                if (r.code === 0) {
                                                    layer.msg('删除成功', {icon:1});
                                                    btnEl.closest('tr').remove();
                                                } else {
                                                    layer.msg(r.message || '删除失败', {icon:2});
                                                }
                                            },
                                            error: function() { layer.msg('请求失败', {icon:2}); }
                                        });
                                    });
                                });
                            });
                        }
                    });
                } else {
                    layer.msg('加载映射数据失败', {icon:2});
                }
            });
        } else if (obj.event === 'edit') {
            layer.open({ type:2, title:'编辑渠道：'+obj.data.name, shade:0.1, area:['680px','90%'], content:'/admin/cmspro/aiproxy/channels/form?id='+obj.data.id });
        } else if (obj.event === 'test') {
            var loadIdx = layer.load(1, {content:'测试中...', shade:[0.3, '#000']});
            $.ajax({
                url: '/admin/cmspro/aiproxy/api/channels/' + obj.data.id + '/test',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        if (res.data && res.data.success === false) {
                            layer.msg(res.data.message || '连通性测试失败', {icon:2, time:3000});
                        } else {
                            openModelsLayer(obj.data.id, obj.data.name, res.data && res.data.models ? res.data.models : []);
                        }
                    } else {
                        layer.msg(res.message || '连通性测试失败', {icon:2, time:3000});
                    }
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        } else if (obj.event === 'disable') {
            layer.confirm('确定禁用渠道「' + obj.data.name + '」？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/admin/cmspro/aiproxy/api/channels/' + obj.data.id + '/disable',
                    type: 'POST',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('已禁用', {icon:1}, function() { table.reload('channel-table'); }); }
                        else { layer.msg(res.message || '操作失败', {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'enable') {
            $.ajax({
                url: '/admin/cmspro/aiproxy/api/channels/' + obj.data.id + '/enable',
                type: 'POST',
                success: function(res) {
                    if (res.code === 0) { layer.msg('已启用', {icon:1}, function() { table.reload('channel-table'); }); }
                    else { layer.msg(res.message || '操作失败', {icon:2}); }
                },
                error: function() { layer.msg('请求失败', {icon:2}); }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此渠道？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/cmspro/aiproxy/api/channels/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('channel-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
