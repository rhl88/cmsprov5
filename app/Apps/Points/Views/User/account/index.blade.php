<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的积分</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .points-card-list {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        padding: 20px;
    }
    .points-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        padding: 24px;
        min-width: 200px;
        flex: 1;
        text-align: center;
        transition: box-shadow 0.3s;
    }
    .points-card:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.12);
    }
    .points-card .type-name {
        font-size: 16px;
        color: #333;
        margin-bottom: 12px;
    }
    .points-card .balance {
        font-size: 36px;
        font-weight: 700;
        color: #1e9fff;
        line-height: 1.2;
    }
    .points-card .unit {
        font-size: 14px;
        color: #999;
        margin-top: 8px;
    }
    .points-footer {
        text-align: center;
        padding: 20px;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">我的积分</div>
        <div class="layui-card-body">
            <div class="points-card-list" id="pointsCardList"></div>
            <div class="points-footer">
                <button class="layui-btn layui-btn-normal" id="btnTransactions">
                    <i class="fa fa-list"></i> 查看流水
                </button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    $.get('/api/user/points/accounts', function(r) {
        if (r.code === 0 && r.data) {
            var list = r.data.balances || [];
            if (list.length === 0) {
                $('#pointsCardList').html('<div style="text-align:center;color:#999;padding:40px">暂无积分数据</div>');
                return;
            }
            var html = '';
            $.each(list, function(i, item) {
                html += '<div class="points-card">';
                html += '<div class="type-name">' + item.type_name + '</div>';
                html += '<div class="balance">' + item.balance + '</div>';
                html += '<div class="unit">' + (item.unit || '') + '</div>';
                html += '</div>';
            });
            $('#pointsCardList').html(html);
        } else {
            $('#pointsCardList').html('<div style="text-align:center;color:#999;padding:40px">加载失败</div>');
        }
    });

    $('#btnTransactions').on('click', function() {
        parent.PearAdmin.changePage({
            id: 'points_transactions',
            title: '积分流水',
            url: '/user/points/transactions',
            type: '_iframe',
            close: true
        });
    });
});
</script>
</body>
</html>
