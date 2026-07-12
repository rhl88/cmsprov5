<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>编辑午盘总结</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <button class="layui-btn layui-btn-sm" onclick="history.back()"><i class="fa fa-arrow-left"></i> 返回</button>
            <span style="margin-left:10px;">编辑午盘总结</span>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" style="padding:20px;" lay-filter="summaryForm">
                <input type="hidden" name="id" value="{{ $summary->id ?? '' }}">
                <div class="layui-form-item">
                    <label class="layui-form-label">总结日期</label>
                    <div class="layui-input-inline" style="width:200px;">
                        <input type="text" name="summary_date" class="layui-input" value="{{ $summary->summary_date ?? date('Y-m-d') }}" readonly>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">大盘方向</label>
                    <div class="layui-input-block">
                        <input type="text" name="market_direction" class="layui-input" value="{{ $summary->market_direction ?? '' }}" placeholder="如：震荡上行、弱势调整">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">热门概念</label>
                    <div class="layui-input-block">
                        <input type="text" name="hot_concepts" class="layui-input" value="{{ $summary->hot_concepts ?? '' }}" placeholder="逗号分隔，如：新能源,芯片,人工智能">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">AI分析</label>
                    <div class="layui-input-block">
                        <textarea name="ai_analysis" class="layui-textarea" style="height:150px;" placeholder="AI生成的分析内容">{{ $summary->ai_analysis ?? '' }}</textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">人工点评</label>
                    <div class="layui-input-block">
                        <textarea name="human_comment" class="layui-textarea" style="height:150px;" placeholder="人工补充的点评内容">{{ $summary->human_comment ?? '' }}</textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">风险提示</label>
                    <div class="layui-input-block">
                        <textarea name="risk_warning" class="layui-textarea" style="height:100px;" placeholder="风险提示">{{ $summary->risk_warning ?? '' }}</textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button class="layui-btn" lay-submit lay-filter="saveSummary">保存</button>
                        @if(isset($summary) && $summary->status == 0)
                        <button class="layui-btn layui-btn-normal" lay-submit lay-filter="publishSummary">保存并发布</button>
                        @endif
                        <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function(){
    var form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    form.on('submit(saveSummary)', function(data) {
        var id = data.field.id;
        var url = id ? '/api/admin/cmspro/aistock/summaries/' + id : '/api/admin/cmspro/aistock/summaries';
        var method = id ? 'PUT' : 'POST';
        $.ajax({
            url: url, type: method, data: data.field, dataType: 'json',
            success: function(res) {
                if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ location.href = '/admin/cmspro/aistock/summaries'; }); }
                else { layer.msg(res.message, {icon:2}); }
            }
        });
        return false;
    });

    form.on('submit(publishSummary)', function(data) {
        var id = data.field.id;
        if (!id) { layer.msg('请先保存', {icon:0}); return false; }
        $.ajax({
            url: '/api/admin/cmspro/aistock/summaries/' + id, type: 'PUT', data: data.field, dataType: 'json',
            success: function(res) {
                if (res.code === 0) {
                    $.ajax({
                        url: '/api/admin/cmspro/aistock/summaries/' + id + '/publish', type: 'PUT', dataType: 'json',
                        success: function(res2) {
                            if (res2.code === 0) { layer.msg('发布成功', {icon:1}, function(){ location.href = '/admin/cmspro/aistock/summaries'; }); }
                            else { layer.msg(res2.message, {icon:2}); }
                        }
                    });
                } else { layer.msg(res.message, {icon:2}); }
            }
        });
        return false;
    });
});
</script>
</body>
</html>
