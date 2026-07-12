@extends('cmsprohome::layouts.simple')

@section('title', '我的应用 - CMSPRO[思普科创]')

<div class="section" style="padding-top: 24px;">
    <div class="section-inner" style=" margin: 0; ">
        <div id="myAppsContent">
            <div style="text-align: center; padding: 40px 24px;">
                <div style="font-size: 36px; margin-bottom: 12px;">📦</div>
                <p style="color: var(--text-secondary);">加载中...</p>
            </div>
        </div>
    </div>
</div>


@section('script')
<script>
var MY_APPS_API = '/api/home/apps/my-apps';
var LOGIN_URL = '{{ url("/user/login") }}';

function formatTime(time) {
    if (!time) return '';
    // 将 ISO 8601 格式转为 YYYY-MM-DD HH:ii:ss
    return time.replace('T', ' ').substring(0, 19);
}

function loadMyApps() {
    fetch(MY_APPS_API, {
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(function(res) { return res.json(); })
    .then(function(result) {
        var container = document.getElementById('myAppsContent');

        if (result.code === 401) {
            container.innerHTML = '<div style="text-align: center; padding: 40px 24px;">' +
                '<div style="font-size: 36px; margin-bottom: 12px;">🔒</div>' +
                '<p style="color: var(--text-secondary); margin-bottom: 12px;">请先登录后查看</p>' +
                '<a href="' + LOGIN_URL + '" class="btn btn-primary">去登录</a>' +
                '</div>';
            return;
        }

        if (result.code !== 0 || !result.data || result.data.items.length === 0) {
            container.innerHTML = '<div style="text-align: center; padding: 40px 24px;">' +
                '<div style="font-size: 36px; margin-bottom: 12px;">📭</div>' +
                '<p style="color: var(--text-secondary);">您还没有获取过任何应用</p>' +
                '<a href="{{ url('/apps/') }}" class="btn btn-primary" style="margin-top: 12px;">去应用市场看看</a>' +
                '</div>';
            return;
        }

        var items = result.data.items;
        var html = '<div class="content-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px;">';

        items.forEach(function(app) {
            var typeLabel = app.type === 'purchase' ? '已购买' : '已下载';
            var typeColor = app.type === 'purchase' ? '#f56c6c' : '#67c23a';
            var appUrl = '{{ url('/apps/') }}/' + app.app_id;

            html += '<div class="content-card" style="display: flex; flex-direction: row; padding: 12px; gap: 12px;">';
            // 应用图标
            html += '    <div style="flex-shrink: 0; width: 56px; height: 56px;">';
            if (app.icon) {
                html += '        <a href="' + appUrl + '" target="_blank"><img src="' + app.icon + '" alt="' + app.name + '" style="width:56px;height:56px;border-radius:8px;object-fit:cover;border:1px solid var(--border);"></a>';
            } else {
                html += '        <a href="' + appUrl + '" target="_blank" style="display:flex;align-items:center;justify-content:center;width:56px;height:56px;border-radius:8px;border:1px solid var(--border);font-size:24px;">📦</a>';
            }
            html += '    </div>';
            // 应用信息
            html += '    <div style="flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: space-between;">';
            html += '        <h3 style="font-size: 14px; margin: 0 0 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><a href="' + appUrl + '" target="_blank" style="color: var(--text-color); text-decoration: none;">' + app.name + '</a></h3>';
            html += '        <div style="display: flex; gap: 8px; font-size: 12px; color: var(--text-light); flex-wrap: wrap;">';
            html += '            <span style="color: var(--primary);">v' + (app.latest_version || '1.0.0') + '</span>';
            html += '            <span>' + (app.price == '0' || app.price == '0.00' ? '免费' : '¥' + app.price) + '</span>';
            if (app.category) {
                html += '            <span>' + app.category.name + '</span>';
            }
            html += '        </div>';
            html += '        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">';
            html += '            <span style="font-size: 11px; padding: 1px 6px; border-radius: 3px; background: ' + typeColor + '15; color: ' + typeColor + ';">' + typeLabel + '</span>';
            html += '            <span style="font-size: 11px; color: var(--text-light);">' + formatTime(app.acquired_time) + '</span>';
            html += '        </div>';
            html += '    </div>';
            html += '</div>';
        });

        html += '</div>';
        container.innerHTML = html;
    })
    .catch(function() {
        document.getElementById('myAppsContent').innerHTML = '<div style="text-align: center; padding: 40px 24px;">' +
            '<p style="color: #f56c6c;">加载失败，请刷新重试</p>' +
            '</div>';
    });
}

loadMyApps();
</script>
@endsection
