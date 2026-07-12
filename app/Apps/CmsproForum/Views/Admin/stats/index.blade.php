<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>论坛统计</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .stat-card {
        text-align: center;
        padding: 25px 10px;
    }
    .stat-card .stat-icon {
        font-size: 30px;
        margin-bottom: 8px;
    }
    .stat-card .stat-value {
        font-size: 28px;
        font-weight: 700;
        margin: 8px 0 5px;
        line-height: 1.2;
    }
    .stat-card .stat-label {
        color: #999;
        font-size: 14px;
    }
    .trend-table {
        width: 100%;
    }
    .trend-table th,
    .trend-table td {
        text-align: center;
        padding: 8px 12px;
        border-bottom: 1px solid #f0f0f0;
    }
    .trend-table th {
        background: #f8f8f8;
        font-weight: 600;
        color: #333;
    }
    .trend-bar {
        display: inline-block;
        height: 16px;
        border-radius: 3px;
        vertical-align: middle;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-file-text stat-icon" style="color:#1e9fff"></i>
                    <p class="stat-value" id="totalTopics">0</p>
                    <span class="stat-label">总帖数</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-comment stat-icon" style="color:#16b777"></i>
                    <p class="stat-value" id="totalReplies">0</p>
                    <span class="stat-label">总回复</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-plus-circle stat-icon" style="color:#ffb800"></i>
                    <p class="stat-value" id="todayTopics">0</p>
                    <span class="stat-label">今日新帖</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-comments stat-icon" style="color:#ff5722"></i>
                    <p class="stat-value" id="todayReplies">0</p>
                    <span class="stat-label">今日回复</span>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-row layui-col-space15">
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-users stat-icon" style="color:#a233c6"></i>
                    <p class="stat-value" id="totalUsers">0</p>
                    <span class="stat-label">总用户</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-clock stat-icon" style="color:#e6a23c"></i>
                    <p class="stat-value" id="pendingTopics">0</p>
                    <span class="stat-label">待审核帖子</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-flag stat-icon" style="color:#f56c6c"></i>
                    <p class="stat-value" id="pendingReports">0</p>
                    <span class="stat-label">待处理举报</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3 layui-col-sm6">
            <div class="layui-card">
                <div class="layui-card-body stat-card">
                    <i class="fa fa-eye stat-icon" style="color:#409eff"></i>
                    <p class="stat-value" id="totalViews">0</p>
                    <span class="stat-label">总浏览量</span>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">30天趋势</div>
        <div class="layui-card-body">
            <table class="trend-table" id="trendTable">
                <thead>
                    <tr>
                        <th>日期</th>
                        <th>新帖数</th>
                        <th>新回复</th>
                        <th>新用户</th>
                        <th>趋势</th>
                    </tr>
                </thead>
                <tbody id="trendBody">
                    <tr><td colspan="5" style="color:#999;padding:30px">加载中...</td></tr>
                </tbody>
            </table>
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

    // 加载统计概览
    $.get('/admin/cmspro/forum/api/stats', function(res) {
        if (res.code === 0 && res.data) {
            var d = res.data;
            $('#totalTopics').text(d.total_topics || 0);
            $('#totalReplies').text(d.total_replies || 0);
            $('#todayTopics').text(d.today_topics || 0);
            $('#todayReplies').text(d.today_replies || 0);
            $('#totalUsers').text(d.total_users || 0);
            $('#pendingTopics').text(d.pending_topics || 0);
            $('#pendingReports').text(d.pending_reports || 0);
            $('#totalViews').text(d.total_views || 0);
        }
    });

    // 加载30天趋势
    $.get('/admin/cmspro/forum/api/stats/trend', function(res) {
        if (res.code === 0 && res.data) {
            var list = res.data.items || res.data || [];
            if (list.length === 0) {
                $('#trendBody').html('<tr><td colspan="5" style="color:#999;padding:30px">暂无数据</td></tr>');
                return;
            }
            var maxTopics = Math.max.apply(null, list.map(function(i) { return i.topic_count || 0; })) || 1;
            var html = '';
            $.each(list, function(i, item) {
                var barWidth = Math.round((item.topic_count || 0) / maxTopics * 100);
                html += '<tr>';
                html += '<td>' + (item.date || '') + '</td>';
                html += '<td>' + (item.topic_count || 0) + '</td>';
                html += '<td>' + (item.reply_count || 0) + '</td>';
                html += '<td>' + (item.new_users || 0) + '</td>';
                html += '<td><span class="trend-bar" style="width:' + barWidth + '%;background:#1e9fff"></span></td>';
                html += '</tr>';
            });
            $('#trendBody').html(html);
        } else {
            $('#trendBody').html('<tr><td colspan="5" style="color:#999;padding:30px">加载失败</td></tr>');
        }
    });
});
</script>
</body>
</html>
