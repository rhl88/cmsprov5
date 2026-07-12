<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分商城</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .shop-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px 20px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        margin-bottom: 16px;
    }
    .shop-header .title {
        font-size: 20px;
        font-weight: 700;
        color: #333;
    }
    .goods-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 16px;
        padding: 0;
    }
    .goods-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        overflow: hidden;
        transition: box-shadow 0.3s, transform 0.2s;
        cursor: pointer;
    }
    .goods-card:hover {
        box-shadow: 0 6px 24px rgba(0,0,0,0.12);
        transform: translateY(-2px);
    }
    .goods-card .cover {
        width: 100%;
        height: 200px;
        object-fit: cover;
        display: block;
        background: #f2f2f2;
    }
    .goods-card .cover-placeholder {
        width: 100%;
        height: 200px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f6f6f6;
        color: #ccc;
        font-size: 48px;
    }
    .goods-card .info {
        padding: 14px 16px;
    }
    .goods-card .name {
        font-size: 15px;
        font-weight: 600;
        color: #333;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-bottom: 8px;
    }
    .goods-card .meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .goods-card .price {
        font-size: 16px;
        font-weight: 700;
        color: #ff5722;
    }
    .goods-card .stock {
        font-size: 12px;
        color: #999;
    }
    .goods-card .actions {
        padding: 0 16px 14px;
        text-align: right;
    }
    .goods-empty {
        text-align: center;
        color: #999;
        padding: 60px 20px;
        font-size: 14px;
    }
    .search-bar {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        padding: 16px 20px;
        margin-bottom: 16px;
    }
    .pagination-bar {
        text-align: center;
        padding: 16px 0;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="shop-header">
        <span class="title"><i class="fa fa-shopping-bag"></i> 积分商城</span>
    </div>

    <div class="search-bar">
        <form class="layui-form" lay-filter="goodsFilter">
            <div class="layui-inline">
                <div class="layui-input-inline" style="width:160px">
                    <select name="category_id" id="search-category">
                        <option value="">全部分类</option>
                    </select>
                </div>
            </div>
            <div class="layui-inline">
                <div class="layui-input-inline" style="width:200px">
                    <input type="text" name="keyword" placeholder="搜索商品名称" class="layui-input">
                </div>
            </div>
            <div class="layui-inline">
                <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch">
                    <i class="fa fa-search"></i> 搜索
                </button>
                <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary">
                    <i class="fa fa-refresh"></i> 重置
                </button>
            </div>
        </form>
    </div>

    <div class="goods-grid" id="goodsGrid"></div>
    <div class="goods-empty" id="goodsEmpty" style="display:none">
        <i class="fa fa-inbox" style="font-size:48px;color:#ddd;display:block;margin-bottom:12px"></i>
        暂无商品
    </div>
    <div class="pagination-bar" id="paginationBar"></div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'form', 'laypage'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var form = layui.form;
    var laypage = layui.laypage;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var currentPage = 1;
    var pageSize = 12;
    var searchParams = {};

    // 格式化价格显示
    function formatPrice(item) {
        if (item.price_type == 1) {
            return item.points_price + '积分';
        } else if (item.price_type == 2) {
            return item.points_price + '积分+¥' + item.cash_price;
        } else if (item.price_type == 3) {
            return '¥' + item.cash_price;
        }
        return '-';
    }

    // 格式化库存
    function formatStock(item) {
        if (item.stock == 0 || item.stock == null) {
            return '不限';
        }
        return '库存 ' + item.stock;
    }

    // 加载分类下拉
    $.get('/api/user/cmspro/pointshop/categories', function(r) {
        if (r.code === 0 && r.data) {
            var list = r.data.items || r.data || [];
            var h = '<option value="">全部分类</option>';
            $.each(list, function(i, item) {
                h += '<option value="' + item.id + '">' + item.name + '</option>';
            });
            $('#search-category').html(h);
            form.render('select');
        }
    });

    // 加载商品列表
    function loadGoods(page) {
        currentPage = page || 1;
        var params = $.extend({}, searchParams, { page: currentPage, limit: pageSize });
        var loading = layer.load();

        $.get('/api/user/cmspro/pointshop/goods', params, function(r) {
            layer.close(loading);
            if (r.code === 0 && r.data) {
                var items = r.data.items || [];
                var total = r.data.pagination ? r.data.pagination.total : 0;

                if (items.length === 0) {
                    $('#goodsGrid').html('');
                    $('#goodsEmpty').show();
                    $('#paginationBar').html('');
                    return;
                }

                $('#goodsEmpty').hide();
                var html = '';
                $.each(items, function(i, item) {
                    html += '<div class="goods-card" data-id="' + item.id + '">';
                    if (item.cover) {
                        html += '<img class="cover" src="' + item.cover + '" alt="' + item.name + '">';
                    } else {
                        html += '<div class="cover-placeholder"><i class="fa fa-image"></i></div>';
                    }
                    html += '<div class="info">';
                    html += '<div class="name" title="' + item.name + '">' + item.name + '</div>';
                    html += '<div class="meta">';
                    html += '<span class="price">' + formatPrice(item) + '</span>';
                    html += '<span class="stock">' + formatStock(item) + '</span>';
                    html += '</div>';
                    html += '</div>';
                    html += '<div class="actions">';
                    var btnText = item.price_type == 3 ? '立即购买' : '立即兑换';
                    html += '<button class="layui-btn layui-btn-sm layui-btn-normal btn-exchange" data-id="' + item.id + '" data-name="' + item.name + '">' + btnText + '</button>';
                    html += '</div>';
                    html += '</div>';
                });
                $('#goodsGrid').html(html);

                // 分页
                if (total > pageSize) {
                    laypage.render({
                        elem: 'paginationBar',
                        count: total,
                        limit: pageSize,
                        curr: currentPage,
                        jump: function(obj, first) {
                            if (!first) {
                                loadGoods(obj.curr);
                            }
                        }
                    });
                } else {
                    $('#paginationBar').html('');
                }
            } else {
                $('#goodsGrid').html('');
                $('#goodsEmpty').show();
                $('#paginationBar').html('');
            }
        }).fail(function() {
            layer.close(loading);
            layer.msg('加载失败', { icon: 2 });
        });
    }

    // 初始加载
    loadGoods(1);

    // 搜索
    form.on('submit(btnSearch)', function(data) {
        searchParams = data.field;
        loadGoods(1);
        return false;
    });

    // 点击商品卡片弹出详情
    $(document).on('click', '.goods-card', function(e) {
        if ($(e.target).hasClass('btn-exchange')) return;
        var id = $(this).data('id');
        var name = $(this).find('.name').text() || '商品详情';
        layer.open({
            type: 2,
            title: name,
            shade: 0.3,
            area: ['900px', '650px'],
            content: '/user/cmspro/pointshop/detail?id=' + id
        });
    });

    // 兑换按钮
    $(document).on('click', '.btn-exchange', function(e) {
        e.stopPropagation();
        var id = $(this).data('id');
        var name = $(this).data('name');
        layer.open({
            type: 2,
            title: name,
            shade: 0.3,
            area: ['900px', '650px'],
            content: '/user/cmspro/pointshop/detail?id=' + id
        });
    });
});
</script>
</body>
</html>
