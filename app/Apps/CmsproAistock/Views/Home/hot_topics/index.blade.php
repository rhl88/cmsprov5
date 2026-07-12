@extends('aistock::layouts.home')

@section('title', '热点排行 - AI智能选股')

@section('styles')
<style>
    .hot-list { background: #fff; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
    .hot-item { display: flex; align-items: center; padding: 15px 0; border-bottom: 1px solid #f0f0f0; }
    .hot-item:last-child { border-bottom: none; }
    .hot-rank { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; margin-right: 15px; flex-shrink: 0; }
    .hot-rank.top1 { background: #FF5722; color: #fff; }
    .hot-rank.top2 { background: #FFB800; color: #fff; }
    .hot-rank.top3 { background: #FF9800; color: #fff; }
    .hot-rank.other { background: #e8e8e8; color: #666; }
    .hot-content { flex: 1; }
    .hot-title { font-size: 16px; font-weight: 500; margin-bottom: 5px; }
    .hot-concept { display: inline-block; background: #e6f7ff; color: #1890ff; padding: 2px 8px; border-radius: 3px; font-size: 12px; margin-right: 8px; }
    .hot-heat { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; }
    .hot-heat.high { background: #fff1f0; color: #f5222d; }
    .hot-heat.medium { background: #fff7e6; color: #fa8c16; }
    .hot-heat.low { background: #f0f5ff; color: #2f54eb; }
    .hot-stocks { font-size: 13px; color: #999; margin-top: 3px; }
    .loading { text-align: center; padding: 40px; color: #999; }
    .empty { text-align: center; padding: 40px; color: #999; }
    .refresh-btn { float: right; padding: 5px 15px; background: #1890ff; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
    .refresh-btn:hover { background: #40a9ff; }
    .section-title { font-size: 18px; font-weight: bold; margin-bottom: 15px; color: #333; }
</style>
@endsection

@section('content')
<div class="hot-list">
    <div style="overflow:hidden;">
        <span class="section-title"><i class="fa fa-fire"></i> 今日热点排行 TOP20</span>
        <button class="refresh-btn" onclick="loadHotTopics()"><i class="fa fa-refresh"></i> 刷新</button>
    </div>
    <div id="hotListContainer">
        <div class="loading"><i class="fa fa-spinner fa-spin"></i> 加载中...</div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function loadHotTopics() {
    var container = document.getElementById('hotListContainer');
    container.innerHTML = '<div class="loading"><i class="fa fa-spinner fa-spin"></i> 加载中...</div>';

    fetch('/api/aistock/hot-topics')
        .then(function(response) { return response.json(); })
        .then(function(res) {
            if (res.code !== 0 || !res.data || res.data.length === 0) {
                container.innerHTML = '<div class="empty"><i class="fa fa-info-circle"></i> 暂无热点数据，请稍后再试</div>';
                return;
            }

            var html = '';
            res.data.forEach(function(item) {
                var rankClass = item.rank === 1 ? 'top1' : (item.rank === 2 ? 'top2' : (item.rank === 3 ? 'top3' : 'other'));
                var heatClass = item.heat_score >= 80 ? 'high' : (item.heat_score >= 50 ? 'medium' : 'low');
                var heatText = item.heat_score >= 80 ? '极高' : (item.heat_score >= 60 ? '高' : (item.heat_score >= 40 ? '中' : '低'));

                html += '<div class="hot-item">';
                html += '<div class="hot-rank ' + rankClass + '">' + item.rank + '</div>';
                html += '<div class="hot-content">';
                html += '<div class="hot-title">' + escapeHtml(item.title) + '</div>';
                html += '<div>';
                if (item.concept) {
                    html += '<span class="hot-concept">' + escapeHtml(item.concept) + '</span>';
                }
                html += '<span class="hot-heat ' + heatClass + '">热度 ' + item.heat_score + ' (' + heatText + ')</span>';
                html += '</div>';
                html += '</div>';
                html += '</div>';
            });

            container.innerHTML = html;
        })
        .catch(function() {
            container.innerHTML = '<div class="empty"><i class="fa fa-exclamation-circle"></i> 加载失败，请稍后重试</div>';
        });
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

loadHotTopics();
</script>
@endsection
