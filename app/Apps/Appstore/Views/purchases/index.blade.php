<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>购买订单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    #purchaseTable th, #purchaseTable td { border: 1px solid #e6e6e6; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status" id="filterStatus">
                                <option value="">全部</option>
                                <option value="0">待支付</option>
                                <option value="1">已支付</option>
                                <option value="2">已关闭</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">应用</label>
                        <div class="layui-input-inline" style="width:150px;">
                            <input type="text" name="app_id" placeholder="应用ID" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">订单号</label>
                        <div class="layui-input-inline" style="width:200px;">
                            <input type="text" name="out_trade_no" placeholder="商户订单号" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button type="button" class="layui-btn layui-btn-sm" id="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>

            <table class="layui-table" lay-skin="line" lay-size="lg" id="purchaseTable">
                <thead>
                    <tr>
                        <th width="70" align="center">ID</th>
                        <th>商户订单号</th>
                        <th width="130" align="center">应用</th>
                        <th width="110" align="center">应用ID</th>
                        <th width="90" align="center">金额</th>
                        <th width="90" align="center">状态</th>
                        <th width="160" align="center">支付时间</th>
                        <th width="160" align="center">创建时间</th>
                    </tr>
                </thead>
                <tbody id="purchaseTbody">
                    <tr><td colspan="8" style="text-align:center;color:#999;">加载中...</td></tr>
                </tbody>
            </table>
            <div id="paginationBar" style="text-align:right;margin-top:15px;"></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'laypage'], function(){
    var form = layui.form,
        $ = layui.jquery,
        laypage = layui.laypage;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var currentPage = 1;
    var pageSize = 15;

    var statusMap = {0:'待支付', 1:'已支付', 2:'已关闭'};
    var statusClass = {0:'layui-bg-blue', 1:'layui-bg-green', 2:'layui-bg-gray'};

    function loadList(page) {
        page = page || 1;
        currentPage = page;
        var params = { limit: pageSize, page: page };
        $.each($('.layui-form').serializeArray(), function(i, item) {
            if (item.value) params[item.name] = item.value;
        });
        $('#purchaseTbody').html('<tr><td colspan="8" style="text-align:center;color:#999;"><i class="fa fa-spinner fa-spin"></i> 加载中...</td></tr>');
        $.get('/admin/appstore/api/purchases', params, function(res) {
            if (res.code !== 0 || !res.data || !res.data.items) {
                $('#purchaseTbody').html('<tr><td colspan="8" style="text-align:center;color:#999;">暂无数据</td></tr>');
                $('#paginationBar').html('');
                return;
            }
            var items = res.data.items || [];
            var html = '';
            $.each(items, function(i, d) {
                html += '<tr>'
                    + '<td align="center">' + d.id + '</td>'
                    + '<td>' + (d.out_trade_no || '-') + '</td>'
                    + '<td align="center">' + (d.app_name || d.app_id || '-') + '</td>'
                    + '<td align="center">' + (d.app_id || '-') + '</td>'
                    + '<td align="center">¥' + parseFloat(d.price||0).toFixed(2) + '</td>'
                    + '<td align="center"><span class="layui-badge ' + (statusClass[d.status]||'') + '">' + (statusMap[d.status]||'未知') + '</span></td>'
                    + '<td align="center">' + (d.paid_at || '-') + '</td>'
                    + '<td align="center">' + (d.create_time || '-') + '</td>'
                    + '</tr>';
            });
            if (html === '') html = '<tr><td colspan="8" style="text-align:center;color:#999;">暂无数据</td></tr>';
            $('#purchaseTbody').html(html);

            var total = res.data.pagination ? res.data.pagination.total : 0;
            if (total > pageSize) {
                laypage.render({
                    elem: 'paginationBar',
                    count: total,
                    limit: pageSize,
                    curr: page,
                    layout: ['count','prev','page','next','limit'],
                    limits: [10,15,30,50],
                    jump: function(obj, first) {
                        if (!first) loadList(obj.curr);
                    }
                });
            } else {
                $('#paginationBar').html('');
            }
        });
    }

    $('#btnSearch').on('click', function(){ loadList(1); });
    loadList(1);
});
</script>
</body>
</html>
