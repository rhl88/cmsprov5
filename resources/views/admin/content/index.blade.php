<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>内容管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .cpreview { padding: 18px 22px; }
        .cpreview-title { font-size: 20px; font-weight: 600; color: #222; line-height: 1.4; margin-bottom: 12px; word-break: break-word; }
        .cpreview-meta { display: flex; flex-wrap: wrap; gap: 6px 22px; padding: 10px 14px; background: #f8f9fa; border: 1px solid #eef0f2; border-radius: 4px; font-size: 13px; color: #666; margin-bottom: 6px; }
        .cpreview-meta strong { color: #333; font-weight: 500; }
        .cpreview-row { display: flex; padding: 9px 2px; border-bottom: 1px dashed #eef0f2; font-size: 14px; }
        .cpreview-row:last-child { border-bottom: none; }
        .cpreview-label { flex: 0 0 110px; color: #888; font-size: 13px; line-height: 22px; }
        .cpreview-value { flex: 1; min-width: 0; color: #333; line-height: 22px; word-break: break-word; }
        .cpreview-text { white-space: pre-wrap; }
        .cpreview-content { line-height: 1.8; }
        .cpreview-content img { max-width: 100%; height: auto; }
        .cpreview-img { max-width: 220px; max-height: 160px; border: 1px solid #eef0f2; border-radius: 4px; }
        .cpreview-empty { color: #bbb; }
        .cpreview-color { display: inline-block; width: 14px; height: 14px; border-radius: 3px; border: 1px solid #e6e6e6; vertical-align: -2px; margin-right: 6px; }
        /* 「添加内容」下拉：分类过多超出可视高度时限制最大高度并出现滚动条 */
        .content-add-dropdown { max-height: calc(100vh - 120px); overflow-y: auto; }
        /* 分类树：子级缩进体现层级，分组标题保持正文颜色 */
        .content-add-dropdown .layui-menu-item-group > ul { padding-left: 14px; }
        .content-add-dropdown .layui-menu-item-group > .layui-menu-body-title { color: rgba(0, 0, 0, .8); }
        /* 移动内容弹窗：分类树选择 */
        .content-move-panel { padding: 12px 16px; }
        .content-move-tip { padding: 8px 12px; margin-bottom: 10px; background: #f8f9fa; border: 1px solid #eef0f2; border-radius: 4px; font-size: 13px; color: #666; }
        .content-move-tip strong { color: #333; font-weight: 600; }
        .content-move-empty { color: #bbb; }
        /* 左侧内容分类面板：布局参照附件管理页分组面板 */
        /* 整屏锁定：页面自身不滚动，左栏固定，仅右侧内容列内部独立滚动 */
        html, body { height: 100%; overflow: hidden; }
        .content-wrap { display: flex; gap: 12px; height: calc(100vh - 24px); overflow: hidden; }
        .category-panel { width: 220px; min-width: 220px; min-height: 0; background: #fff; border-radius: 6px; display: flex; flex-direction: column; }
        .category-panel.collapsed { display: none; }
        .category-panel .panel-header { padding: 12px 15px; border-bottom: 1px solid #f0f0f0; font-weight: 600; font-size: 14px; white-space: nowrap; }
        .category-panel .panel-body { flex: 1; overflow-y: auto; padding: 8px 0; }
        .cat-item { padding: 8px 15px; cursor: pointer; display: flex; align-items: center; gap: 4px; font-size: 13px; color: #333; transition: background .2s; }
        .cat-item:hover { background: #f6f6f6; }
        .cat-item.active { background: #e8f5e9; color: #16b777; font-weight: 500; }
        .cat-item .cat-arrow { font-size: 12px; color: #999; flex: 0 0 12px; cursor: pointer; }
        .cat-item .cat-arrow-blank { flex: 0 0 12px; }
        .cat-item .cat-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .cat-item .cat-model { color: #999; font-size: 12px; max-width: 60px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .cat-item.active .cat-model { color: #16b777; }
        .cat-children { padding-left: 14px; }
        .category-panel-toggle { margin-left: -12px; width: 16px; min-width: 16px; background: #fff; border-radius: 4px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #999; transition: background .2s; }
        .category-panel-toggle:hover { color: #16b777; }
        .content-panel { flex: 1; display: flex; flex-direction: column; gap: 12px; min-width: 0; min-height: 0; overflow-y: auto; }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container" style="padding: 12px;">
    <div class="content-wrap">
        <div class="category-panel" id="categoryPanel">
            <div class="panel-header">
                <span class="header-text"><i class="fa fa-folder-open-o"></i> 内容分类</span>
            </div>
            <div class="panel-body" id="categoryList"></div>
        </div>
        <div class="category-panel-toggle" id="categoryPanelToggle" title="展开/收起分类面板">
            <i class="fa fa-chevron-left"></i>
        </div>

        <div class="content-panel">
            <div class="layui-card">
                <div class="layui-card-body">
                    <form class="layui-form" action="">
                        <div class="layui-inline">
                            <div class="layui-input-inline">
                                <input type="text" name="keyword" placeholder="标题关键词" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline">
                                <select name="category_id" id="searchCategoryId">
                                    <option value="">全部分类</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline">
                                <select name="status">
                                    <option value="">全部状态</option>
                                    <option value="0">草稿</option>
                                    <option value="1">已发布</option>
                                    <option value="2">已下架</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-inline">
                            <button class="layui-btn layui-btn-md" lay-submit lay-filter="content-query">
                                <i class="layui-icon layui-icon-search"></i> 查询
                            </button>
                            <button type="reset" class="layui-btn layui-btn-md layui-btn-primary" id="contentResetBtn">
                                <i class="layui-icon layui-icon-refresh"></i> 重置
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="layui-card" style="flex:1; display:flex; flex-direction:column;">
                <div class="layui-card-body" style="flex:1; display:flex; flex-direction:column;">
                    <table id="content-table" lay-filter="content-table"></table>
                </div>
            </div>
        </div>
    </div>

    <script type="text/html" id="content-toolbar">
        <button class="layui-btn layui-btn-sm" id="btnAddContent" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 添加内容 <i class="layui-icon layui-icon-down layui-font-12"></i>
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    <script type="text/html" id="content-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="content-status-tpl">
        {{# if(d.status === 0){ }}
            <span class="layui-badge layui-bg-orange">草稿</span>
        {{# } else if(d.status === 1){ }}
            <span class="layui-badge layui-bg-green">已发布</span>
        {{# } else if(d.status === 2){ }}
            <span class="layui-badge">已下架</span>
        {{# } else { }}
            <span class="layui-badge layui-bg-gray">{{ d.status }}</span>
        {{# } }}
    </script>

    <script type="text/html" id="content-category-tpl">
        {{# if(d.category){ }}{{ d.category.name }}{{# } else { }}-{{# } }}
    </script>

    <script type="text/html" id="content-model-tpl">
        {{# if(d.model){ }}{{ d.model.name }}{{# } else { }}-{{# } }}
    </script>

    <script type="text/html" id="content-author-tpl">
        {{# if(d.user){ }}{{ d.user.name }}{{# } else { }}-{{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'dropdown'], function() {
        var table = layui.table;
        var treeTable = layui.treeTable;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;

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

        var addCategoryMenuData = [];
        // 原始分类树数据，供移动内容弹窗使用
        var categoryTreeData = [];
        // 移动弹窗中当前选中的目标分类
        var moveSelectedCategory = null;
        // 左侧分类树：当前选中分类（null 表示"全部内容"）
        var currentCategory = null;
        // 分类扁平映射，按 id 快速定位树节点
        var categoryMap = {};

        loadCategoryTree();

        function loadCategoryTree() {
            $.ajax({
                url: '/api/admin/content-categories/tree',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var options = '<option value="">全部分类</option>';
                        function buildOptions(items, level) {
                            if (!items || !items.length) return;
                            items.forEach(function(item) {
                                var prefix = '';
                                for (var i = 0; i < level; i++) prefix += '├─ ';
                                options += '<option value="' + item.id + '">' + prefix + item.name + '</option>';
                                if (item.children && item.children.length) {
                                    buildOptions(item.children, level + 1);
                                }
                            });
                        }
                        buildOptions(res.data, 0);
                        $('#searchCategoryId').html(options);
                        form.render('select');

                        addCategoryMenuData = buildAddMenuData(res.data);
                        categoryTreeData = res.data;
                        categoryMap = {};
                        indexCategoryTree(categoryTreeData);
                        renderCategoryTree();
                    }
                }
            });
        }

        // 扁平索引分类树，供左侧点击时按 id 还原节点数据
        function indexCategoryTree(items) {
            (items || []).forEach(function(item) {
                categoryMap[item.id] = item;
                if (item.children && item.children.length) {
                    indexCategoryTree(item.children);
                }
            });
        }

        // 渲染左侧分类树：一级默认展开，绑定模型的分类显示模型名
        function renderCategoryTree() {
            var html = '<div class="cat-item' + (currentCategory ? '' : ' active') + '" data-id="">'
                + '<div class="cat-name"><i class="fa fa-list" style="margin-right:4px;"></i> 全部内容</div>'
                + '</div>';
            html += buildCategoryTreeHtml(categoryTreeData);
            $('#categoryList').html(html);
        }

        function buildCategoryTreeHtml(items) {
            var html = '';
            (items || []).forEach(function(item) {
                var hasChildren = item.children && item.children.length;
                // 一级分类默认展开，其余默认收起
                var spread = item.parent_id === 0 || item.parent_id === undefined;
                html += '<div class="cat-item" data-id="' + item.id + '" title="' + escapeHtml(item.name) + '">'
                    + (hasChildren
                        ? '<i class="layui-icon cat-arrow ' + (spread ? 'layui-icon-down' : 'layui-icon-right') + '"></i>'
                        : '<span class="cat-arrow-blank"></span>')
                    + '<div class="cat-name">' + escapeHtml(item.name) + '</div>'
                    + (item.model_name ? '<span class="cat-model">' + escapeHtml(item.model_name) + '</span>' : '')
                    + '</div>';
                if (hasChildren) {
                    html += '<div class="cat-children"' + (spread ? '' : ' style="display:none;"') + '>'
                        + buildCategoryTreeHtml(item.children)
                        + '</div>';
                }
            });
            return html;
        }

        // 左侧分类点击：高亮选中并联动筛选右侧表格（含子分类）
        function selectCategory($item) {
            var id = String($item.data('id') || '');
            $('#categoryList .cat-item').removeClass('active');
            if (id === '') {
                currentCategory = null;
                $('#categoryList .cat-item').first().addClass('active');
                $('#searchCategoryId').val('');
                form.render('select');
                table.reload('content-table', { where: {}, page: { curr: 1 } });
                return;
            }
            currentCategory = categoryMap[Number(id)] || null;
            $item.addClass('active');
            $('#searchCategoryId').val(id);
            form.render('select');
            table.reload('content-table', { where: $.extend({}, getCategoryWhere()), page: { curr: 1 } });
        }

        // 左侧选中分类时的查询条件：按整棵子树筛选
        function getCategoryWhere() {
            return currentCategory ? { category_id: currentCategory.id, include_children: 1 } : {};
        }

        // 构建无限级分类菜单：有子分类的节点渲染为可展开分组，叶子分类点击后添加内容
        function buildAddMenuData(items) {
            var menu = [];
            if (!items || !items.length) return menu;
            items.forEach(function(item) {
                var children = buildAddMenuData(item.children || []);
                var node = {
                    title: item.name,
                    id: 'cat_' + item.id,
                    categoryId: item.id,
                    modelAlias: item.model_alias || '',
                    modelName: item.model_name || '',
                    categoryName: item.name || '',
                    // 有子分类时点击用于展开/收起，不可作为添加入口
                    disabled: children.length === 0 && (item.model_alias || '') === ''
                };
                if (children.length) {
                    node.type = 'group';
                    node.child = children;
                }
                menu.push(node);
            });
            return menu;
        }

        var cols = [[
            { type: 'checkbox', fixed: 'left' },
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '标题', field: 'title', minWidth: 180 },
            { title: '分类', field: 'category.name', align: 'center', width: 120, sort: true, templet: '#content-category-tpl' },
            { title: '模型', field: 'model.name', align: 'center', width: 100, templet: '#content-model-tpl' },
            { title: '作者', field: 'user.name', align: 'center', width: 90, templet: '#content-author-tpl' },
            { title: '发布时间', field: 'create_time', align: 'center', width: 170, sort: true },
            { title: '浏览', field: 'pv', align: 'center', width: 80, sort: true },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#content-status-tpl' },
            { title: '操作', toolbar: '#content-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#content-table',
            url: '/api/admin/contents',
            request: { pageName: 'page', limitName: 'per_page' },
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#content-toolbar',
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

        form.on('submit(content-query)', function(data) {
            // 左侧选中分类时以其为准（含子分类），否则使用表单中的分类下拉
            table.reload('content-table', { where: $.extend({}, data.field, getCategoryWhere()), page: { curr: 1 } });
            return false;
        });

        // 重置：清空左侧选中并回到全部内容
        $('#contentResetBtn').on('click', function() {
            currentCategory = null;
            selectCategory($('#categoryList .cat-item').first());
        });

        // 左侧分类面板：点击分类选中，点击箭头仅展开/收起子级（不触发选中）
        $('#categoryList').on('click', '.cat-item', function(e) {
            var $arrow = $(e.target).closest('.cat-arrow');
            if ($arrow.length) {
                var $children = $arrow.closest('.cat-item').next('.cat-children');
                if (!$children.length) return;
                var willSpread = !$children.is(':visible');
                $children.toggle(150);
                $arrow.toggleClass('layui-icon-down', willSpread).toggleClass('layui-icon-right', !willSpread);
                return;
            }
            selectCategory($(this));
        });

        // 分类面板折叠切换（参照附件管理页分组面板）
        $('#categoryPanelToggle').on('click', function() {
            var $panel = $('#categoryPanel');
            var collapsed = !$panel.hasClass('collapsed');
            $panel.toggleClass('collapsed', collapsed);
            $(this).find('i').toggleClass('fa-chevron-left', !collapsed).toggleClass('fa-chevron-right', collapsed);
        });

        table.on('toolbar(content-table)', function(obj) {
            if (obj.event === 'add') {
                if (addCategoryMenuData.length === 0) {
                    layer.msg('分类数据加载中，请稍后再试', { icon: 3, time: 1000 });
                    return;
                }
                // 左侧已选中绑定模型的分类：直接打开添加内容弹出层
                if (currentCategory && (currentCategory.model_alias || '') !== '') {
                    openAddContentLayer(currentCategory.id, currentCategory.name, currentCategory.model_alias, currentCategory.model_name);
                    return;
                }
                dropdown.render({
                    elem: '#btnAddContent',
                    show: true,
                    className: 'content-add-dropdown',
                    // 分类树默认收起，点击分组标题展开子分类；手风琴模式：展开时自动收起同级其它分组
                    isSpreadItem: false,
                    accordion: true,
                    data: addCategoryMenuData,
                    click: function(menudata) {
                        if (!menudata.modelAlias) {
                            layer.msg('该分类未绑定模型，请选择其他分类', { icon: 5 });
                            return;
                        }
                        openAddContentLayer(menudata.categoryId, menudata.categoryName, menudata.modelAlias, menudata.modelName);
                    }
                });
                // 左侧选中未绑定模型的分类时，自动展开下拉中该分类对应的节点
                if (currentCategory) {
                    expandDropdownToCategory(currentCategory.id);
                }
            } else if (obj.event === 'refresh') {
                table.reload('content-table');
            } else if (obj.event === 'batchRemove') {
                window.batchRemove(obj);
            }
        });

        // 打开添加内容弹出层
        function openAddContentLayer(categoryId, categoryName, modelAlias, modelName) {
            layer.open({
                type: 2,
                title: '添加内容' + (categoryName ? ' - ' + categoryName : '') + (modelName ? '（' + modelName + '）' : ''),
                maxmin: true,
                success: function(layero, idx) {
                    layer.full(idx);
                },
                shade: 0.1,
                area: ['90vw', '90vh'],
                content: '/admin/content/form?category_id=' + categoryId + '&model_alias=' + modelAlias
            });
        }

        // 下拉分类菜单渲染后，自动展开到指定分类节点（layui 分组展开态由 layui-menu-item-up/down 标识）
        function expandDropdownToCategory(categoryId) {
            var $panel = $('.content-add-dropdown');
            var $target = null;
            $panel.find('li').each(function() {
                var item = $(this).data('item');
                if (item && String(item.categoryId) === String(categoryId)) {
                    $target = $(this);
                    return false;
                }
            });
            if (!$target || !$target.length) return;

            // 从最顶层祖先到目标节点依次展开收起状态的分组，保证路径可见
            var $chain = $target.parents('li.layui-menu-item-group').toArray().reverse();
            if ($target.hasClass('layui-menu-item-group')) {
                $chain.push($target[0]);
            }
            $chain.forEach(function(el) {
                var $li = $(el);
                if ($li.hasClass('layui-menu-item-up')) {
                    $li.children('.layui-menu-body-title').trigger('click');
                }
            });
        }

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: [
                        { title: '编辑', id: 'edit' },
                        { title: '移动', id: 'move' },
                        { title: String(obj.data.status) === '1' ? '下架' : '发布', id: 'toggleStatus' },
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            window.edit(obj);
                        } else if (menudata.id === 'move') {
                            window.move(obj);
                        } else if (menudata.id === 'toggleStatus') {
                            window.toggleStatus(obj);
                        } else if (menudata.id === 'del') {
                            window.remove(obj);
                        }
                    }
                });
            }
        });

        // 双击列表行：按内容所属模型的字段配置加载并预览内容
        table.on('rowDouble(content-table)', function(obj) {
            window.preview(obj);
        });

        // 移动弹窗：单击分类行选中目标分类
        table.on('row(move-category-table)', function(obj) {
            moveSelectedCategory = obj.data;
            obj.tr.addClass('layui-table-click').siblings().removeClass('layui-table-click');
        });

        var previewMainFields = [
            { key: 'category_id', label: '分类' },
            { key: 'title', label: '标题' },
            { key: 'summary', label: '摘要' },
            { key: 'keywords', label: '关键词' },
            { key: 'cover_image', label: '封面图' },
            { key: 'author', label: '作者' },
            { key: 'source', label: '来源' },
            { key: 'published_at', label: '发布时间' },
            { key: 'content', label: '正文' },
            { key: 'sort', label: '排序' },
            { key: 'status', label: '状态' }
        ];

        // 已在预览头部展示的字段，字段明细区不再重复
        var previewMetaKeys = {
            category_id: true,
            title: true,
            author: true,
            publish_at: true,
            published_at: true,
            sort: true,
            status: true
        };

        window.preview = function(obj) {
            var loading = layer.load(1);
            $.ajax({
                url: '/api/admin/contents/' + obj.data.id,
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code !== 0 || !res.data) {
                        layer.close(loading);
                        layer.msg(res.message || '内容加载失败', { icon: 2, time: 1500 });
                        return;
                    }
                    var content = res.data;
                    var modelId = content.model_id || (content.model ? content.model.id : null);
                    if (!modelId) {
                        layer.close(loading);
                        openPreview(content, null, []);
                        return;
                    }
                    $.ajax({
                        url: '/api/admin/content-models/' + modelId,
                        type: 'GET',
                        dataType: 'json',
                        success: function(modelRes) {
                            layer.close(loading);
                            var model = modelRes.code === 0 ? modelRes.data : null;
                            openPreview(content, model, model && model.fields ? model.fields : []);
                        },
                        error: function() {
                            layer.close(loading);
                            openPreview(content, null, []);
                        }
                    });
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            });
        };

        function openPreview(content, model, extFields) {
            var html = '<div class="cpreview">'
                + '<div class="cpreview-title">' + escapeHtml(content.title || '（无标题）') + '</div>'
                + '<div class="cpreview-meta">'
                + '<span>分类：<strong>' + escapeHtml(content.category ? content.category.name : '-') + '</strong></span>'
                + '<span>模型：<strong>' + escapeHtml(content.model ? content.model.name : '-') + '</strong></span>'
                + '<span>作者：<strong>' + escapeHtml(content.user ? content.user.name : '-') + '</strong></span>'
                + '<span>状态：<strong>' + previewStatusText(content.status) + '</strong></span>'
                + '<span>发布时间：<strong>' + escapeHtml(content.publish_at || '-') + '</strong></span>'
                + '<span>浏览：<strong>' + (content.pv || 0) + '</strong></span>'
                + '</div>'
                + '<div class="cpreview-fields">' + buildPreviewRows(content, model, extFields) + '</div>'
                + '</div>';

            layer.open({
                type: 1,
                title: '内容预览',
                shade: 0.1,
                maxmin: true,
                area: ['800px', '85%'],
                content: html,
                success: function(layero) {
                    // 显式限制内容区高度，避免内容过长时溢出弹窗且无法滚动
                    var content = layero.find('.layui-layer-content');
                    var titleHeight = layero.find('.layui-layer-title').outerHeight() || 0;
                    var padding = (parseFloat(content.css('padding-top')) || 0)
                        + (parseFloat(content.css('padding-bottom')) || 0);
                    content.css({
                        height: Math.max(layero.height() - titleHeight - padding, 0),
                        overflowY: 'auto'
                    });
                }
            });
        }

        // 组合字段顺序：优先使用模型设计器保存的 field_config，缺失时回退默认顺序
        function buildPreviewRows(content, model, extFields) {
            var extMap = {};
            var extList = [];
            for (var i = 0; i < (extFields || []).length; i++) {
                extMap[extFields[i].id] = extFields[i];
                extList.push(extFields[i]);
            }
            extList.sort(function(a, b) {
                return (a.sort || 0) - (b.sort || 0);
            });

            var ordered = [];
            var usedExtIds = {};
            var usedMainKeys = {};
            var configFields = model && model.field_config && model.field_config.fields ? model.field_config.fields : [];

            if (configFields.length) {
                var sorted = configFields.slice().sort(function(a, b) {
                    var aOrder = a.order == null ? 999 : a.order;
                    var bOrder = b.order == null ? 999 : b.order;
                    return aOrder - bOrder;
                });
                for (var s = 0; s < sorted.length; s++) {
                    var item = sorted[s];
                    if (item.type === 'extension') {
                        var extId = item.extId || (item.key ? String(item.key).replace('ext_', '') : '');
                        // 隐藏字段也要标记为已处理，避免后续补入时被重新展示
                        if (!extId || usedExtIds[extId]) {
                            continue;
                        }
                        usedExtIds[extId] = true;
                        if (item.visible === false || !extMap[extId]) {
                            continue;
                        }
                        ordered.push({ type: 'extension', field: extMap[extId] });
                    } else {
                        if (usedMainKeys[item.key]) {
                            continue;
                        }
                        usedMainKeys[item.key] = true;
                        if (item.visible === false) {
                            continue;
                        }
                        ordered.push({ type: 'main', key: item.key, label: item.label || item.key });
                    }
                }
            } else {
                for (var m = 0; m < previewMainFields.length; m++) {
                    ordered.push({ type: 'main', key: previewMainFields[m].key, label: previewMainFields[m].label });
                    usedMainKeys[previewMainFields[m].key] = true;
                }
            }

            // 补入配置中缺失的主字段（如新增字段后未保存配置）
            for (var n = 0; n < previewMainFields.length; n++) {
                if (!usedMainKeys[previewMainFields[n].key]) {
                    ordered.push({ type: 'main', key: previewMainFields[n].key, label: previewMainFields[n].label });
                }
            }

            // 补入配置中缺失的扩展字段（如新增字段后未保存配置）
            for (var e = 0; e < extList.length; e++) {
                if (!usedExtIds[extList[e].id]) {
                    ordered.push({ type: 'extension', field: extList[e] });
                }
            }

            var rows = '';
            for (var r = 0; r < ordered.length; r++) {
                var row = ordered[r];
                if (row.type === 'main') {
                    if (previewMetaKeys[row.key]) {
                        continue;
                    }
                    rows += previewRow(row.label, previewMainValue(row.key, content));
                } else {
                    var extValue = content.extension && typeof content.extension === 'object'
                        ? content.extension[row.field.field]
                        : null;
                    rows += previewRow(row.field.name, previewExtValue(row.field, extValue));
                }
            }
            return rows;
        }

        function previewRow(label, valueHtml) {
            return '<div class="cpreview-row">'
                + '<div class="cpreview-label">' + escapeHtml(label) + '</div>'
                + '<div class="cpreview-value">' + valueHtml + '</div>'
                + '</div>';
        }

        function previewMainValue(key, content) {
            switch (key) {
                case 'summary':
                    return previewText(content.summary);
                case 'cover_image':
                case 'image':
                    return content.image
                        ? '<img class="cpreview-img" src="' + escapeHtml(content.image) + '" alt="封面图">'
                        : '<span class="cpreview-empty">-</span>';
                case 'source':
                    return previewText(content.source);
                case 'content':
                    return content.content
                        ? '<div class="cpreview-content">' + content.content + '</div>'
                        : '<span class="cpreview-empty">-</span>';
                default:
                    return previewText(content[key]);
            }
        }

        function previewExtValue(field, value) {
            var formType = field.form_type || 'text';

            if (value === null || value === undefined || value === '') {
                return '<span class="cpreview-empty">-</span>';
            }

            switch (formType) {
                case 'tinymce':
                    return '<div class="cpreview-content">' + value + '</div>';
                case 'image':
                    return '<img class="cpreview-img" src="' + escapeHtml(value) + '" alt="">';
                case 'file':
                    return '<a href="' + escapeHtml(value) + '" target="_blank" rel="noopener">查看文件</a>';
                case 'select':
                case 'radio':
                    return previewText(extOptionLabel(field, value));
                case 'checkbox':
                    var values = Array.isArray(value) ? value : String(value).split(',');
                    var labels = [];
                    for (var i = 0; i < values.length; i++) {
                        if (String(values[i]) === '') {
                            continue;
                        }
                        labels.push(extOptionLabel(field, values[i]));
                    }
                    return labels.length
                        ? previewText(labels.join('、'))
                        : '<span class="cpreview-empty">-</span>';
                case 'switch':
                    return previewText(value == 1 || value === '1' || value === 'true' ? '是' : '否');
                case 'color':
                    return '<div><span class="cpreview-color" style="background:' + escapeHtml(value) + '"></span>'
                        + escapeHtml(value) + '</div>';
                default:
                    return previewText(value);
            }
        }

        // 选项字段把存储值转换为选项文案
        function extOptionLabel(field, value) {
            var options = field.form_config && field.form_config.options ? field.form_config.options : [];
            for (var i = 0; i < options.length; i++) {
                var opt = options[i];
                var optValue = typeof opt === 'object' && opt !== null ? opt.value : opt;
                if (String(optValue) === String(value)) {
                    return typeof opt === 'object' && opt !== null ? opt.label : opt;
                }
            }
            return value;
        }

        function previewText(value) {
            if (value === null || value === undefined || value === '') {
                return '<span class="cpreview-empty">-</span>';
            }
            return '<div class="cpreview-text">' + escapeHtml(value) + '</div>';
        }

        function previewStatusText(status) {
            if (status === 0 || status === '0') return '草稿';
            if (status === 1 || status === '1') return '已发布';
            if (status === 2 || status === '2') return '已下架';
            return '-';
        }

        function escapeHtml(str) {
            if (str === null || str === undefined) {
                return '';
            }
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        window.edit = function(obj) {
            layer.open({
                type: 2,
                title: '编辑内容：' + obj.data.title,
                maxmin: true,
                success: function(layero, idx) {
                    layer.full(idx);
                },
                shade: 0.1,
                area: ['90vw', '90vh'],
                content: '/admin/content/form?id=' + obj.data.id
            });
        };

        // 移动内容：弹窗内以树形展示分类，仅允许移动到内容模型一致的分类
        window.move = function(obj) {
            if (!categoryTreeData.length) {
                layer.msg('分类数据加载中，请稍后再试', { icon: 3, time: 1000 });
                return;
            }

            var currentModelId = Number(obj.data.model_id || (obj.data.model ? obj.data.model.id : 0));
            var currentModelName = obj.data.model ? (obj.data.model.name || '') : '';
            moveSelectedCategory = null;

            var html = '<div class="content-move-panel">'
                + '<div class="content-move-tip">当前内容模型：<strong>' + escapeHtml(currentModelName || '未知') + '</strong>，只能移动到相同内容模型的分类下。</div>'
                + '<table id="move-category-table" lay-filter="move-category-table"></table>'
                + '</div>';

            layer.open({
                type: 1,
                title: '移动内容：' + (obj.data.title || ''),
                shade: 0.1,
                area: ['620px', '560px'],
                content: html,
                btn: ['确定移动', '取消'],
                success: function() {
                    treeTable.render({
                        elem: '#move-category-table',
                        id: 'move-category-table',
                        data: buildMoveTreeData(categoryTreeData),
                        tree: {
                            view: { expandAllDefault: false },
                            data: { idKey: 'id', parentIdKey: 'parent_id' }
                        },
                        cols: [[
                            { field: 'name', title: '分类名称', minWidth: 220 },
                            {
                                field: 'model_name',
                                title: '内容模型',
                                width: 150,
                                align: 'center',
                                templet: function(d) {
                                    return d.model_name ? escapeHtml(d.model_name) : '<span class="content-move-empty">未绑定</span>';
                                }
                            }
                        ]],
                        page: false,
                        height: 400,
                        skin: 'line'
                    });
                },
                yes: function(index) {
                    if (!moveSelectedCategory) {
                        layer.msg('请选择目标分类', { icon: 5 });
                        return;
                    }
                    if (!moveSelectedCategory.model_id) {
                        layer.msg('目标分类未绑定内容模型，无法移动', { icon: 5 });
                        return;
                    }
                    if (currentModelId && Number(moveSelectedCategory.model_id) !== currentModelId) {
                        layer.msg('目标分类的内容模型与当前内容不一致，禁止移动', { icon: 5 });
                        return;
                    }

                    var loading = layer.load();
                    $.ajax({
                        url: '/api/admin/contents/' + obj.data.id + '/move',
                        type: 'PUT',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify({ category_id: moveSelectedCategory.id }),
                        success: function(res) {
                            layer.close(loading);
                            if (res.code === 0) {
                                layer.close(index);
                                layer.msg('移动成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('content-table');
                                });
                            } else {
                                layer.msg(res.message || '移动失败', { icon: 2, time: 1500 });
                            }
                        },
                        error: function() {
                            layer.close(loading);
                            layer.msg('请求失败', { icon: 2, time: 1500 });
                        }
                    });
                }
            });
        };

        // 构造移动弹窗的分类树数据：保留 children 层级，treeTable 按树结构渲染
        function buildMoveTreeData(items) {
            var result = [];
            (items || []).forEach(function(item) {
                var node = {
                    id: item.id,
                    parent_id: item.parent_id || 0,
                    name: item.name,
                    model_id: item.model_id || 0,
                    model_name: item.model_name || ''
                };
                if (item.children && item.children.length) {
                    node.children = buildMoveTreeData(item.children);
                }
                result.push(node);
            });
            return result;
        }

        // 已发布内容执行下架，草稿/已下架内容执行发布
        window.toggleStatus = function(obj) {
            var isPublished = String(obj.data.status) === '1';
            var targetStatus = isPublished ? 2 : 1;
            var actionText = isPublished ? '下架' : '发布';
            layer.confirm('确定要' + actionText + '「' + (obj.data.title || '该内容') + '」吗？', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/contents/' + obj.data.id + '/status',
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ status: targetStatus }),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg(actionText + '成功', { icon: 1, time: 1000 }, function() {
                                table.reload('content-table');
                            });
                        } else {
                            layer.msg(res.message || actionText + '失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        };

        window.remove = function(obj) {
            layer.confirm('确定要删除该内容？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/contents/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('content-table');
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

        window.batchRemove = function(obj) {
            var checkData = table.checkStatus('content-table').data;
            if (checkData.length === 0) {
                layer.msg('未选中数据', { icon: 3, time: 1000 });
                return false;
            }
            var ids = checkData.map(function(item) { return item.id; });
            layer.confirm('确定要删除选中的 ' + ids.length + ' 条内容？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/contents/batch',
                    type: 'DELETE',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ ids: ids }),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('content-table');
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
