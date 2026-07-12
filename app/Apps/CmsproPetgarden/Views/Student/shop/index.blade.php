@extends('petgarden::layouts.app')

@section('title', '商店 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🛒 商店</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <!-- 商店Tab切换 -->
    <div class="ai-card">
        <div style="display:flex;border-bottom:2px solid var(--ai-border);">
            <div class="shop-tab active" data-tab="school" style="flex:1;text-align:center;padding:10px 0;cursor:pointer;font-size:14px;font-weight:bold;color:var(--ai-primary);border-bottom:2px solid var(--ai-primary);margin-bottom:-2px;">🏫 学校商店</div>
            <div class="shop-tab" data-tab="family" style="flex:1;text-align:center;padding:10px 0;cursor:pointer;font-size:14px;color:var(--ai-text-muted);">🏠 家庭商店</div>
        </div>
    </div>

    <!-- 分类筛选 -->
    <div class="ai-card">
        <div style="display:flex;gap:8px;">
            <select id="filter-category" style="flex:1;padding:6px 10px;border:1px solid var(--ai-border);border-radius:6px;font-size:13px;">
                <option value="">全部分类</option>
            </select>
        </div>
    </div>

    <!-- 商品列表 -->
    <div id="item-list">
        <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
    </div>
    <div style="text-align:center;padding:8px 0;">
        <button type="button" class="ai-btn" id="load-more-items" style="font-size:13px;display:none;">加载更多</button>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/student">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="/pet/student/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item active" href="/pet/student/shop">
            <span class="tab-icon">🛒</span>
            <span>商店</span>
        </a>
        <a class="ai-tab-item" href="/pet/student/points">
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
        var currentTab = 'school';
        var itemPage = 1;
        var categories = [];

        // 加载分类
        function loadCategories() {
            $.ajax({
                url: '/pet/student/api/shop/categories',
                type: 'GET',
                data: { source: currentTab },
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        categories = res.data || [];
                        var html = '<option value="">全部分类</option>';
                        categories.forEach(function(c) {
                            html += '<option value="' + c.id + '">' + c.name + '</option>';
                        });
                        $('#filter-category').html(html);
                    }
                }
            });
        }

        // 加载商品
        function loadItems(reset) {
            if (reset) itemPage = 1;
            var params = {
                source: currentTab,
                page: itemPage,
                per_page: 20
            };
            var categoryId = $('#filter-category').val();
            if (categoryId) params.category_id = categoryId;

            $.ajax({
                url: '/pet/student/api/shop/items',
                type: 'GET',
                data: params,
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data.items || [];
                        var html = '';
                        items.forEach(function(item) {
                            var stockText = item.stock == -1 ? '无限' : item.stock;
                            var petTag = item.is_pet_supplies == 1
                                ? ' <span style="font-size:11px;background:var(--ai-warning);color:#fff;padding:1px 4px;border-radius:3px;">宠物用品</span>'
                                : '';
                            html += '<div class="ai-card" style="margin-bottom:10px;">' +
                                '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                                '<div><span style="font-size:15px;font-weight:bold;">' + item.name + '</span>' + petTag + '</div>' +
                                '<div style="font-size:16px;font-weight:bold;color:var(--ai-primary);">' + item.price + ' <span style="font-size:12px;">积分</span></div>' +
                                '</div>' +
                                (item.description ? '<div style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;">' + item.description + '</div>' : '') +
                                '<div style="font-size:12px;color:var(--ai-text-muted);margin-top:4px;">库存：' + stockText +
                                (item.category ? ' | 分类：' + item.category.name : '') + '</div>' +
                                (item.is_pet_supplies == 1 && (item.mood_increase > 0 || item.hunger_increase > 0)
                                    ? '<div style="font-size:12px;color:var(--ai-success);margin-top:4px;">' +
                                      (item.mood_increase > 0 ? '心情+' + item.mood_increase + ' ' : '') +
                                      (item.hunger_increase > 0 ? '饱食+' + item.hunger_increase : '') + '</div>'
                                    : '') +
                                '<div style="margin-top:8px;text-align:right;">' +
                                '<button class="ai-btn ai-btn-primary buy-item-btn" data-id="' + item.id + '" data-name="' + item.name + '" data-price="' + item.price + '" style="font-size:13px;padding:4px 16px;">购买</button>' +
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

        // Tab切换
        $('.shop-tab').on('click', function() {
            var tab = $(this).data('tab');
            if (tab === currentTab) return;
            currentTab = tab;
            $('.shop-tab').removeClass('active').css({
                'color': 'var(--ai-text-muted)',
                'border-bottom': 'none',
                'font-weight': 'normal'
            });
            $(this).addClass('active').css({
                'color': 'var(--ai-primary)',
                'border-bottom': '2px solid var(--ai-primary)',
                'font-weight': 'bold'
            });
            loadCategories();
            loadItems(true);
        });

        // 购买商品
        $(document).on('click', '.buy-item-btn', function() {
            var itemId = $(this).data('id');
            var itemName = $(this).data('name');
            var itemPrice = $(this).data('price');
            layer.open({
                type: 1,
                title: '购买 - ' + itemName,
                shade: 0.3,
                area: ['80%', '220px'],
                content: '<form style="padding:15px;">' +
                    '<div class="ai-form-group"><label>购买数量</label><input type="number" id="buy-quantity" value="1" min="1" class="layui-input"></div>' +
                    '<div style="font-size:13px;color:var(--ai-text-muted);margin-top:8px;">预计花费：<span id="buy-total" style="color:var(--ai-primary);font-weight:bold;">' + itemPrice + '</span> 积分</div>' +
                    '<button type="button" class="ai-btn ai-btn-primary" id="submit-buy" style="width:100%;margin-top:12px;">确认购买</button></form>'
            });
            $('#buy-quantity').on('input', function() {
                var qty = parseInt($(this).val()) || 1;
                $('#buy-total').text(itemPrice * qty);
            });
            $(document).on('click', '#submit-buy', function() {
                var quantity = parseInt($('#buy-quantity').val()) || 1;
                $.ajax({
                    url: '/pet/student/api/shop/purchase',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        item_id: itemId,
                        quantity: quantity,
                        source: currentTab
                    }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('购买成功', {icon: 1}, function() {
                                layer.closeAll();
                                loadItems(true);
                            });
                        } else {
                            layer.msg(res.message || '购买失败', {icon: 2});
                        }
                    }
                });
            });
        });

        // 筛选
        $('#filter-category').on('change', function() { loadItems(true); });
        $('#load-more-items').on('click', function() { itemPage++; loadItems(false); });

        loadCategories();
        loadItems(true);
    });
</script>
@endpush
