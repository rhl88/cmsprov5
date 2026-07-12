<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的勋章</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .badge-card-list {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        padding: 20px;
    }
    .badge-card {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        padding: 30px 20px;
        min-width: 180px;
        flex: 1;
        text-align: center;
        transition: transform 0.3s, box-shadow 0.3s;
        max-width: 220px;
    }
    .badge-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.12);
    }
    .badge-card .badge-icon {
        font-size: 48px;
        color: #ffb800;
        margin-bottom: 12px;
    }
    .badge-card .badge-name {
        font-size: 16px;
        font-weight: 600;
        color: #333;
        margin-bottom: 8px;
    }
    .badge-card .badge-desc {
        font-size: 13px;
        color: #999;
        margin-bottom: 10px;
        line-height: 1.5;
    }
    .badge-card .badge-time {
        font-size: 12px;
        color: #bbb;
    }
    .badge-empty {
        text-align: center;
        color: #999;
        padding: 60px 20px;
    }
    .badge-empty i {
        font-size: 48px;
        color: #ddd;
        margin-bottom: 16px;
        display: block;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">我的勋章</div>
        <div class="layui-card-body">
            <div class="badge-card-list" id="badgeList">
                <div class="badge-empty">
                    <i class="fa fa-trophy"></i>
                    <p>加载中...</p>
                </div>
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

    $.get('/user/cmspro/forum/api/badges', function(res) {
        if (res.code === 0 && res.data) {
            var list = res.data.items || res.data || [];
            if (list.length === 0) {
                $('#badgeList').html(
                    '<div class="badge-empty">' +
                    '<i class="fa fa-trophy"></i>' +
                    '<p>暂未获得任何勋章</p>' +
                    '<p style="font-size:12px;margin-top:8px">积极参与论坛互动即可获得勋章</p>' +
                    '</div>'
                );
                return;
            }
            var html = '';
            $.each(list, function(i, item) {
                html += '<div class="badge-card">';
                html += '<div class="badge-icon"><i class="fa ' + (item.icon || 'fa-trophy') + '"></i></div>';
                html += '<div class="badge-name">' + (item.name || '') + '</div>';
                html += '<div class="badge-desc">' + (item.description || '') + '</div>';
                html += '<div class="badge-time">获得于 ' + (item.granted_at || item.created_at || '') + '</div>';
                html += '</div>';
            });
            $('#badgeList').html(html);
        } else {
            $('#badgeList').html(
                '<div class="badge-empty">' +
                '<i class="fa fa-exclamation-circle"></i>' +
                '<p>加载失败</p>' +
                '</div>'
            );
        }
    });
});
</script>
</body>
</html>
