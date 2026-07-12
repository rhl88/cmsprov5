@extends('petgarden::layouts.app')

@section('title', '商店管理 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🛒 商店管理</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- 分类管理 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📂</span> 商品分类
            <button type="button" class="ai-btn ai-btn-primary" style="float:right;font-size:13px;padding:4px 12px;" id="add-category-btn">添加分类</button>
        </div>
        <div id="category-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
    </div>

    <!-- 商品列表 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🛍️</span> 商品列表
            <button type="button" class="ai-btn ai-btn-primary" style="float:right;font-size:13px;padding:4px 12px;" id="add-item-btn">添加商品</button>
        </div>
        <div style="display:flex;gap:8px;margin-top:12px;">
            <select id="filter-category" style="flex:1;padding:6px 10px;border:1px solid var(--ai-border);border-radius:6px;font-size:13px;">
                <option value="">全部分类</option>
            </select>
            <select id="filter-status" style="flex:1;padding:6px 10px;border:1px solid var(--ai-border);border-radius:6px;font-size:13px;">
                <option value="">全部状态</option>
                <option value="available">上架</option>
                <option value="unavailable">下架</option>
            </select>
        </div>
        <div id="item-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-items" style="font-size:13px;display:none;">加载更多</button>
        </div>
    </div>

    <!-- 商品发放 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🎁</span> 商品发放
        </div>
        <div style="padding:12px 0;">
            <button type="button" class="ai-btn ai-btn-primary" id="grant-item-btn" style="width:100%;">发放商品给学生</button>
        </div>
    </div>

    <!-- 购买记录 -->
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📋</span> 购买记录
        </div>
        <div id="record-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
        <div style="text-align:center;padding:8px 0;">
            <button type="button" class="ai-btn" id="load-more-records" style="font-size:13px;display:none;">加载更多</button>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/teacher">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item active" href="/pet/teacher/shop">
            <span class="tab-icon">🛒</span>
            <span>商店</span>
        </a>
        <a class="ai-tab-item" href="/pet/teacher/points">
            <span class="tab-icon">⭐</span>
            <span>积分</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    layui.use(['jquery', 'layer'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;
        var itemPage = 1;
        var recordPage = 1;
        var categories = [];

        // 加载分类
        function loadCategories() {
            $.ajax({
                url: '/pet/teacher/api/shop/categories',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        categories = res.data || [];
                        var html = '';
                        if (categories.length === 0) {
                            html = '<p style="color:var(--ai-text-muted);text-align:center;padding:10px 0;">暂无分类，请先添加</p>';
                        } else {
                            categories.forEach(function(c) {
                                html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--ai-border);">' +
                                    '<span style="font-size:14px;">' + c.name + '</span>' +
                                    '<div><button class="ai-btn edit-cat-btn" data-id="' + c.id + '" data-name="' + c.name + '" style="font-size:12px;padding:2px 8px;">编辑</button> ' +
                                    '<button class="ai-btn del-cat-btn" data-id="' + c.id + '" style="font-size:12px;padding:2px 8px;color:var(--ai-danger);">删除</button></div>' +
                                    '</div>';
                            });
                        }
                        $('#category-list').html(html);

                        // 更新筛选下拉
                        var filterHtml = '<option value="">全部分类</option>';
                        categories.forEach(function(c) {
                            filterHtml += '<option value="' + c.id + '">' + c.name + '</option>';
                        });
                        $('#filter-category').html(filterHtml);
                    }
                }
            });
        }

        // 加载商品
        function loadItems(reset) {
            if (reset) itemPage = 1;
            var params = { page: itemPage, per_page: 20 };
            var categoryId = $('#filter-category').val();
            var status = $('#filter-status').val();
            if (categoryId) params.category_id = categoryId;
            if (status) params.status = status;

            $.ajax({
                url: '/pet/teacher/api/shop/items',
                type: 'GET',
                data: params,
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data.items || [];
                        var html = '';
                        items.forEach(function(item) {
                            var statusText = item.status === 'available' ? '上架' : '下架';
                            var statusColor = item.status === 'available' ? 'var(--ai-success)' : 'var(--ai-danger)';
                            var stockText = item.stock == -1 ? '无限' : item.stock;
                            html += '<div style="padding:10px 0;border-bottom:1px solid var(--ai-border);">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<div><span style="font-size:14px;font-weight:bold;">' + item.name + '</span>' +
                                (item.is_pet_supplies == 1 ? ' <span style="font-size:11px;background:var(--ai-warning);color:#fff;padding:1px 4px;border-radius:3px;">宠物用品</span>' : '') +
                                '</div>' +
                                '<span style="font-size:12px;color:' + statusColor + ';">' + statusText + '</span>' +
                                '</div>' +
                                '<div style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;">' +
                                '积分：' + item.price + ' | 库存：' + stockText +
                                (item.category ? ' | 分类：' + item.category.name : '') +
                                '</div>' +
                                '<div style="margin-top:6px;display:flex;gap:6px;">' +
                                '<button class="ai-btn toggle-status-btn" data-id="' + item.id + '" style="font-size:12px;padding:2px 8px;">' + (item.status === 'available' ? '下架' : '上架') + '</button>' +
                                '<button class="ai-btn edit-item-btn" data-id="' + item.id + '" style="font-size:12px;padding:2px 8px;">编辑</button>' +
                                '<button class="ai-btn del-item-btn" data-id="' + item.id + '" style="font-size:12px;padding:2px 8px;color:var(--ai-danger);">删除</button>' +
                                '</div></div>';
                        });
                        if (reset) {
                            $('#item-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无商品</p>');
                        } else {
                            $('#item-list').append(html);
                        }
                        var pagination = res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-items').show();
                        } else {
                            $('#load-more-items').hide();
                        }
                    }
                }
            });
        }

        // 加载购买记录
        function loadRecords(reset) {
            if (reset) recordPage = 1;
            $.ajax({
                url: '/pet/teacher/api/shop/records',
                type: 'GET',
                data: { page: recordPage, per_page: 20 },
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data.items || [];
                        var html = '';
                        items.forEach(function(r) {
                            html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--ai-border);">' +
                                '<div><div style="font-size:14px;">' + (r.item ? r.item.name : '-') + ' × ' + r.quantity + '</div>' +
                                '<div style="font-size:12px;color:var(--ai-text-muted);">' + (r.student ? r.student.name : '-') + ' | ' + r.create_time + '</div></div>' +
                                '<div style="color:var(--ai-danger);font-weight:bold;">-' + r.total_price + '积分</div>' +
                                '</div>';
                        });
                        if (reset) {
                            $('#record-list').html(html || '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无购买记录</p>');
                        } else {
                            $('#record-list').append(html);
                        }
                        var pagination = res.data.pagination;
                        if (pagination && pagination.current_page < pagination.last_page) {
                            $('#load-more-records').show();
                        } else {
                            $('#load-more-records').hide();
                        }
                    }
                }
            });
        }

        // 添加分类
        $('#add-category-btn').on('click', function() {
            layer.open({
                type: 1,
                title: '添加分类',
                shade: 0.3,
                area: ['80%', '200px'],
                content: '<form style="padding:15px;"><div class="ai-form-group"><label>分类名称</label><input type="text" id="cat-name" placeholder="请输入分类名称" class="layui-input"></div>' +
                    '<button type="button" class="ai-btn ai-btn-primary" id="submit-cat" style="width:100%;margin-top:12px;">确认添加</button></form>'
            });
            $(document).on('click', '#submit-cat', function() {
                var name = $('#cat-name').val().trim();
                if (!name) { layer.msg('请输入分类名称', {icon: 0}); return; }
                $.ajax({
                    url: '/pet/teacher/api/shop/categories',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({name: name}),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('添加成功', {icon: 1}, function() { layer.closeAll(); loadCategories(); });
                        } else { layer.msg(res.message || '添加失败', {icon: 2}); }
                    }
                });
            });
        });

        // 编辑/删除分类
        $(document).on('click', '.edit-cat-btn', function() {
            var id = $(this).data('id');
            var oldName = $(this).data('name');
            layer.open({
                type: 1, title: '编辑分类', shade: 0.3, area: ['80%', '200px'],
                content: '<form style="padding:15px;"><div class="ai-form-group"><label>分类名称</label><input type="text" id="edit-cat-name" value="' + oldName + '" class="layui-input"></div>' +
                    '<button type="button" class="ai-btn ai-btn-primary" id="submit-edit-cat" style="width:100%;margin-top:12px;">确认编辑</button></form>'
            });
            $(document).on('click', '#submit-edit-cat', function() {
                var name = $('#edit-cat-name').val().trim();
                if (!name) { layer.msg('请输入分类名称', {icon: 0}); return; }
                $.ajax({
                    url: '/pet/teacher/api/shop/categories/' + id,
                    type: 'PUT',
                    contentType: 'application/json',
                    data: JSON.stringify({name: name}),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('编辑成功', {icon: 1}, function() { layer.closeAll(); loadCategories(); });
                        } else { layer.msg(res.message || '编辑失败', {icon: 2}); }
                    }
                });
            });
        });
        $(document).on('click', '.del-cat-btn', function() {
            var id = $(this).data('id');
            layer.confirm('确定删除该分类？', function() {
                $.ajax({
                    url: '/pet/teacher/api/shop/categories/' + id,
                    type: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon: 1}); loadCategories(); }
                        else { layer.msg(res.message || '删除失败', {icon: 2}); }
                    }
                });
            });
        });

        // 添加商品
        $('#add-item-btn').on('click', function() {
            var catOptions = '<option value="">请选择</option>';
            categories.forEach(function(c) { catOptions += '<option value="' + c.id + '">' + c.name + '</option>'; });
            layer.open({
                type: 1, title: '添加商品', shade: 0.3, area: ['90%', '600px'],
                content: '<form style="padding:15px;max-height:500px;overflow-y:auto;">' +
                    '<div class="ai-form-group"><label>商品名称</label><input type="text" id="item-name" placeholder="请输入商品名称" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>分类</label><select id="item-category" class="layui-input">' + catOptions + '</select></div>' +
                    '<div class="ai-form-group"><label>价格（积分）</label><input type="number" id="item-price" placeholder="请输入价格" class="layui-input" min="0"></div>' +
                    '<div class="ai-form-group"><label>库存（-1为无限）</label><input type="number" id="item-stock" placeholder="请输入库存" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>是否宠物用品</label><select id="item-pet-supplies" class="layui-input"><option value="0">否</option><option value="1">是</option></select></div>' +
                    '<div id="pet-supplies-fields" style="display:none;">' +
                    '<div class="ai-form-group"><label>心情增加值</label><input type="number" id="item-mood" value="0" class="layui-input" min="0"></div>' +
                    '<div class="ai-form-group"><label>饱食度增加值</label><input type="number" id="item-hunger" value="0" class="layui-input" min="0"></div>' +
                    '</div>' +
                    '<div class="ai-form-group"><label>描述</label><textarea id="item-desc" placeholder="请输入商品描述" class="layui-input" style="height:60px;"></textarea></div>' +
                    '<button type="button" class="ai-btn ai-btn-primary" id="submit-item" style="width:100%;margin-top:12px;">确认添加</button></form>'
            });
            $('#item-pet-supplies').on('change', function() {
                $('#pet-supplies-fields').toggle($(this).val() === '1');
            });
            $(document).on('click', '#submit-item', function() {
                var data = {
                    name: $('#item-name').val().trim(),
                    category_id: $('#item-category').val() || null,
                    price: parseInt($('#item-price').val()) || 0,
                    stock: parseInt($('#item-stock').val()) || 0,
                    is_pet_supplies: parseInt($('#item-pet-supplies').val()) || 0,
                    mood_increase: parseInt($('#item-mood').val()) || 0,
                    hunger_increase: parseInt($('#item-hunger').val()) || 0,
                    description: $('#item-desc').val().trim() || null
                };
                if (!data.name || !data.price) { layer.msg('请填写完整信息', {icon: 0}); return; }
                $.ajax({
                    url: '/pet/teacher/api/shop/items',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(data),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('添加成功', {icon: 1}, function() { layer.closeAll(); loadItems(true); });
                        } else { layer.msg(res.message || '添加失败', {icon: 2}); }
                    }
                });
            });
        });

        // 切换状态
        $(document).on('click', '.toggle-status-btn', function() {
            var id = $(this).data('id');
            $.ajax({
                url: '/pet/teacher/api/shop/items/' + id + '/toggle-status',
                type: 'POST',
                success: function(res) {
                    if (res.code === 0) { layer.msg('状态切换成功', {icon: 1}); loadItems(true); }
                    else { layer.msg(res.message || '操作失败', {icon: 2}); }
                }
            });
        });

        // 删除商品
        $(document).on('click', '.del-item-btn', function() {
            var id = $(this).data('id');
            layer.confirm('确定删除该商品？', function() {
                $.ajax({
                    url: '/pet/teacher/api/shop/items/' + id,
                    type: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon: 1}); loadItems(true); }
                        else { layer.msg(res.message || '删除失败', {icon: 2}); }
                    }
                });
            });
        });

        // 发放商品
        $('#grant-item-btn').on('click', function() {
            layer.msg('请使用商品列表中的发放功能', {icon: 0});
        });

        // 筛选
        $('#filter-category, #filter-status').on('change', function() { loadItems(true); });
        $('#load-more-items').on('click', function() { itemPage++; loadItems(false); });
        $('#load-more-records').on('click', function() { recordPage++; loadRecords(false); });

        loadCategories();
        loadItems(true);
        loadRecords(true);
    });
</script>
@endpush
