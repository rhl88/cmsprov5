<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>视频分析详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container" style="padding:16px;">
    <div style="margin-bottom:16px;">
        <button type="button" class="layui-btn layui-btn-sm" onclick="window.history.back()"><i class="fa fa-arrow-left"></i> 返回</button>
        <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnReanalyze"><i class="fa fa-refresh"></i> 重新分析</button>
    </div>

    {{-- 视频基本信息 --}}
    <div class="layui-card">
        <div class="layui-card-header">视频基本信息</div>
        <div class="layui-card-body">
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                @if($video->cover_url)
                <div style="flex-shrink:0;">
                    <img src="{{ $video->cover_url }}" alt="封面" style="max-width:240px;max-height:180px;border-radius:4px;border:1px solid #e6e6e6;">
                </div>
                @endif
                <div style="flex:1;min-width:300px;">
                    <table class="layui-table" lay-skin="line" style="margin:0;">
                        <colgroup><col width="100"><col></colgroup>
                        <tbody>
                            <tr><td style="font-weight:600;">标题</td><td>{{ $video->title or '-' }}</td></tr>
                            <tr><td style="font-weight:600;">博主</td><td>{{ $video->blogger->nickname ?? '-' }}</td></tr>
                            <tr><td style="font-weight:600;">播放量</td><td>{{ $video->play_count ?? 0 }}</td></tr>
                            <tr><td style="font-weight:600;">点赞</td><td>{{ $video->like_count ?? 0 }}</td></tr>
                            <tr><td style="font-weight:600;">评论</td><td>{{ $video->comment_count ?? 0 }}</td></tr>
                            <tr><td style="font-weight:600;">转发</td><td>{{ $video->share_count ?? 0 }}</td></tr>
                            <tr><td style="font-weight:600;">时长</td><td>{{ $video->duration ?? '-' }}</td></tr>
                            <tr><td style="font-weight:600;">发布时间</td><td>{{ $video->published_at ?? '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- 语音转写文本 --}}
    <div class="layui-card">
        <div class="layui-card-header">语音转写文本</div>
        <div class="layui-card-body">
            @if($video->transcript)
                <div style="background:#f8f8f8;padding:12px 16px;border-radius:4px;line-height:1.8;white-space:pre-wrap;max-height:400px;overflow-y:auto;">{{ $video->transcript }}</div>
            @else
                <div style="color:#999;text-align:center;padding:30px 0;">暂无转写内容</div>
            @endif
        </div>
    </div>

    {{-- AI 分析报告 - 内容摘要 --}}
    <div class="layui-card">
        <div class="layui-card-header">AI 分析报告 - 内容摘要</div>
        <div class="layui-card-body">
            @if($video->ai_summary)
                <div style="line-height:1.8;">{{ $video->ai_summary }}</div>
            @else
                <div style="color:#999;text-align:center;padding:20px 0;">暂无分析内容</div>
            @endif
        </div>
    </div>

    {{-- AI 分析报告 - 博主画像 --}}
    <div class="layui-card">
        <div class="layui-card-header">AI 分析报告 - 博主画像</div>
        <div class="layui-card-body">
            @if($video->ai_blogger_profile)
                <div style="line-height:1.8;">{{ $video->ai_blogger_profile }}</div>
            @else
                <div style="color:#999;text-align:center;padding:20px 0;">暂无博主画像</div>
            @endif
        </div>
    </div>

    {{-- AI 分析报告 - 财经概念 --}}
    <div class="layui-card">
        <div class="layui-card-header">AI 分析报告 - 财经概念</div>
        <div class="layui-card-body">
            @php
                $concepts = $video->ai_concepts;
                if (is_string($concepts)) {
                    $concepts = json_decode($concepts, true);
                }
            @endphp
            @if(is_array($concepts) && count($concepts) > 0)
                <table class="layui-table" lay-skin="line">
                    <colgroup><col width="150"><col width="120"><col></colgroup>
                    <thead>
                        <tr><th>概念名称</th><th>分类</th><th>相关度</th></tr>
                    </thead>
                    <tbody>
                        @foreach($concepts as $concept)
                        <tr>
                            <td>{{ $concept['name'] ?? '-' }}</td>
                            <td>{{ $concept['category'] ?? '-' }}</td>
                            <td>{{ $concept['relevance'] ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div style="color:#999;text-align:center;padding:20px 0;">暂无财经概念</div>
            @endif
        </div>
    </div>

    {{-- AI 分析报告 - 情感分析 --}}
    <div class="layui-card">
        <div class="layui-card-header">AI 分析报告 - 情感分析</div>
        <div class="layui-card-body">
            @php
                $sentiment = $video->ai_sentiment;
            @endphp
            <div style="margin-bottom:12px;">
                @if($sentiment === 'bullish')
                    <span class="layui-badge layui-bg-green" style="font-size:14px;padding:4px 16px;">看多</span>
                @elseif($sentiment === 'bearish')
                    <span class="layui-badge layui-bg-red" style="font-size:14px;padding:4px 16px;">看空</span>
                @elseif($sentiment === 'neutral')
                    <span class="layui-badge layui-bg-gray" style="font-size:14px;padding:4px 16px;">中性</span>
                @else
                    <span style="color:#999;">暂无情感分析</span>
                @endif
            </div>
            @if($video->ai_sentiment_detail)
                <div style="line-height:1.8;">{{ $video->ai_sentiment_detail }}</div>
            @endif
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 重新分析
    $('#btnReanalyze').on('click', function(){
        layer.confirm('确定重新分析此视频？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(1, {shade:[0.3,'#000']});
            $.ajax({
                url: '/api/admin/cmspro/videoanalysis/videos/{{ $video->id }}/analyze',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        layer.msg('分析任务已触发，请稍后刷新页面查看结果', {icon:1});
                    } else {
                        layer.msg(res.message || '操作失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('请求失败', {icon:2});
                }
            });
        });
    });
});
</script>
</body>
</html>
