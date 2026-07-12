<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>名医预约</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .appt-quick-grid { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 15px; }
        .appt-quick-card {
            width: calc(33.33% - 10px); min-width: 150px;
            background: #fff; border-radius: 8px; padding: 20px 15px;
            text-align: center; cursor: pointer; transition: all 0.3s;
            border: 1px solid #e8e8e8;
        }
        .appt-quick-card:hover { border-color: #1e9fff; box-shadow: 0 2px 12px rgba(30,159,255,0.15); transform: translateY(-2px); }
        .appt-quick-card i { font-size: 32px; color: #1e9fff; margin-bottom: 10px; display: block; }
        .appt-quick-card h4 { margin: 0 0 5px; font-size: 16px; color: #333; }
        .appt-quick-card p { margin: 0; font-size: 12px; color: #999; }
        .appt-stat-row { display: flex; gap: 15px; margin-top: 20px; }
        .appt-stat-item { flex: 1; background: #fff; border-radius: 8px; padding: 15px; text-align: center; border: 1px solid #e8e8e8; }
        .appt-stat-item .num { font-size: 28px; font-weight: bold; color: #1e9fff; }
        .appt-stat-item .label { font-size: 13px; color: #999; margin-top: 5px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">名医预约</div>
        <div class="layui-card-body">
            <div class="appt-quick-grid">
                <div class="appt-quick-card" onclick="openPage('institutions')">
                    <i class="fa fa-hospital-o"></i>
                    <h4>机构浏览</h4>
                    <p>查找医院和诊所</p>
                </div>
                <div class="appt-quick-card" onclick="openPage('doctors')">
                    <i class="fa fa-user-md"></i>
                    <h4>名医浏览</h4>
                    <p>查找名医专家</p>
                </div>
                <div class="appt-quick-card" onclick="openPage('appointments')">
                    <i class="fa fa-calendar-check-o"></i>
                    <h4>我的预约</h4>
                    <p>查看预约记录</p>
                </div>
                <div class="appt-quick-card" onclick="openPage('patients')">
                    <i class="fa fa-address-card-o"></i>
                    <h4>就诊人管理</h4>
                    <p>管理就诊人信息</p>
                </div>
            </div>

            <div class="appt-stat-row">
                <div class="appt-stat-item">
                    <div class="num" id="statPending">0</div>
                    <div class="label">待确认</div>
                </div>
                <div class="appt-stat-item">
                    <div class="num" id="statConfirmed">0</div>
                    <div class="label">已确认</div>
                </div>
                <div class="appt-stat-item">
                    <div class="num" id="statCompleted">0</div>
                    <div class="label">已完成</div>
                </div>
                <div class="appt-stat-item">
                    <div class="num" id="statCancelled">0</div>
                    <div class="label">已取消</div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery'], function(){
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 加载预约统计
    $.get('/api/user/cmspro/appointment/appointments', { per_page: 1 }, function(res){
        if(res.code === 0 && res.data && res.data.items){
            var items = res.data.items;
            var counts = {0:0, 1:0, 4:0, 7:0};
            items.forEach(function(item){ if(counts[item.status] !== undefined) counts[item.status]++; });
            $('#statPending').text(counts[0]);
            $('#statConfirmed').text(counts[1]);
            $('#statCompleted').text(counts[4]);
            $('#statCancelled').text(counts[7]);
        }
    });
});

function openPage(page) {
    parent.PearAdmin.changePage({
        id: 'appointment-' + page,
        title: page === 'institutions' ? '机构浏览' : page === 'doctors' ? '名医浏览' : page === 'appointments' ? '我的预约' : '就诊人管理',
        url: '/user/cmspro/appointment/' + page,
        type: '_iframe',
        close: true
    });
}
</script>
</body>
</html>
