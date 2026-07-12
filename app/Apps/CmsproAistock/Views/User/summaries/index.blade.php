<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>午盘总结 - AI智能选股</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('User/css/user.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <h3><i class="fa fa-file-text"></i> 午盘总结</h3>
        </div>
        <div class="layui-card-body">
            <div id="summaryList" class="layui-row layui-col-space15">
                <div class="layui-col-md12" style="text-align:center;padding:40px;color:#999;">
                    <i class="fa fa-spinner fa-spin"></i> 加载中...
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    function loadSummaries() {
        $.get('/api/user/cmspro/aistock/summaries', { page: 1, limit: 10 }, function(res) {
            if (res.code !== 0 || !res.data || res.data.length === 0) {
                $('#summaryList').html('<div class="layui-col-md12" style="text-align:center;padding:40px;color:#999;">暂无午盘总结</div>');
                return;
            }

            var html = '';
            res.data.forEach(function(item) {
                var concepts = (item.hot_concepts || '').split(',').filter(function(c){ return c; });
                var conceptHtml = concepts.map(function(c) {
                    return '<span class="layui-badge layui-bg-blue" style="margin-right:5px;">' + c + '</span>';
                }).join('');

                html += '<div class="layui-col-md12">';
                html += '<div class="layui-card">';
                html += '<div class="layui-card-header"><strong>' + item.summary_date + '</strong> <span class="layui-badge layui-bg-green">' + (item.market_direction || '') + '</span></div>';
                html += '<div class="layui-card-body">';
                if (conceptHtml) { html += '<div style="margin-bottom:10px;">' + conceptHtml + '</div>'; }
                if (item.ai_analysis) {
                    html += '<div style="margin-bottom:15px;"><h4 style="color:#1E9FFF;"><i class="fa fa-robot"></i> AI分析</h4><div style="padding:10px;background:#f8f8f8;border-radius:4px;">' + item.ai_analysis.replace(/\n/g, '<br>') + '</div></div>';
                }
                if (item.human_comment) {
                    html += '<div style="margin-bottom:15px;"><h4 style="color:#FF5722;"><i class="fa fa-user"></i> 人工点评</h4><div style="padding:10px;background:#fff8e8;border-radius:4px;">' + item.human_comment.replace(/\n/g, '<br>') + '</div></div>';
                }
                if (item.risk_warning) {
                    html += '<div><h4 style="color:#FFB800;"><i class="fa fa-exclamation-triangle"></i> 风险提示</h4><div style="padding:10px;background:#fff0f0;border-radius:4px;color:#FF5722;">' + item.risk_warning.replace(/\n/g, '<br>') + '</div></div>';
                }
                html += '</div></div></div>';
            });

            $('#summaryList').html(html);
        });
    }

    loadSummaries();
});
</script>
</body>
</html>
