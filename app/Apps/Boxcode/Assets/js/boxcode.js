/**
 * 盒码平台前端脚本
 * 提供全局工具函数：AJAX 请求、HTML 转义、数字格式化、时间格式化、
 * 软件卡片渲染、骨架屏、分页渲染、平台标签映射
 */

/* 平台标签映射 */
var platformLabels = { pc: 'PC端', mobile: '移动端', web: 'Web应用', other: '其他' };

/**
 * 获取 CSRF Token
 */
function bcGetCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

/**
 * GET 请求
 */
function bcGet(url, params, callback) {
    var query = [];
    for (var key in params) {
        if (params.hasOwnProperty(key) && params[key] !== '' && params[key] !== undefined && params[key] !== null) {
            query.push(encodeURIComponent(key) + '=' + encodeURIComponent(params[key]));
        }
    }
    var fullUrl = url + (query.length > 0 ? '?' + query.join('&') : '');

    var xhr = new XMLHttpRequest();
    xhr.open('GET', fullUrl, true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            try {
                var res = JSON.parse(xhr.responseText);
                callback(res);
            } catch (e) {
                callback({ code: -1, msg: '请求失败' });
            }
        }
    };
    xhr.send();
}

/**
 * POST 请求
 */
function bcPost(url, data, callback) {
    var formData = [];
    for (var key in data) {
        if (data.hasOwnProperty(key)) {
            formData.push(encodeURIComponent(key) + '=' + encodeURIComponent(data[key]));
        }
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', url, true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-CSRF-TOKEN', bcGetCsrfToken());
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            try {
                var res = JSON.parse(xhr.responseText);
                callback(res);
            } catch (e) {
                callback({ code: -1, msg: '请求失败' });
            }
        }
    };
    xhr.send(formData.join('&'));
}

/**
 * DELETE 请求
 */
function bcDelete(url, callback) {
    var xhr = new XMLHttpRequest();
    xhr.open('DELETE', url, true);
    xhr.setRequestHeader('X-CSRF-TOKEN', bcGetCsrfToken());
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            try {
                var res = JSON.parse(xhr.responseText);
                callback(res);
            } catch (e) {
                callback({ code: -1, msg: '请求失败' });
            }
        }
    };
    xhr.send();
}

/**
 * HTML 转义，防止 XSS
 */
function escapeHtml(str) {
    if (!str) return '';
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}

/**
 * 数字格式化（千位分隔）
 */
function formatNumber(num) {
    num = parseInt(num, 10) || 0;
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/**
 * 时间格式化（相对时间）
 */
function timeAgo(dateStr) {
    if (!dateStr) return '';
    var date = new Date(dateStr.replace(/-/g, '/'));
    var now = new Date();
    var diff = Math.floor((now - date) / 1000);

    if (diff < 60) return '刚刚';
    if (diff < 3600) return Math.floor(diff / 60) + ' 分钟前';
    if (diff < 86400) return Math.floor(diff / 3600) + ' 小时前';
    if (diff < 2592000) return Math.floor(diff / 86400) + ' 天前';
    if (diff < 31536000) return Math.floor(diff / 2592000) + ' 个月前';
    return Math.floor(diff / 31536000) + ' 年前';
}

/**
 * 渲染软件卡片 HTML（首页用，.bc-software-card 结构）
 */
function renderSoftwareCard(item) {
    var icon = item.icon ? '<img src="' + escapeHtml(item.icon) + '" alt="">' : escapeHtml(item.name ? item.name.charAt(0) : 'S');
    var platformBadge = platformLabels[item.platform] || '其他';
    var sourceBadge = item.has_source_code ? '<span class="bc-sw-source-badge">含源码</span>' : '';
    var tags = '';
    if (item.tags && item.tags.length) {
        tags = '<div class="bc-sw-tags">';
        item.tags.forEach(function(t) { tags += '<span class="bc-sw-tag">' + escapeHtml(t.name || t) + '</span>'; });
        tags += '</div>';
    }
    var stars = '';
    var rating = parseFloat(item.avg_rating || 0);
    for (var i = 1; i <= 5; i++) {
        stars += i <= Math.round(rating) ? '★' : '☆';
    }

    var html = '<a href="' + BOXCODE_BASE_URL + '/software/' + (item.slug || item.id) + '" class="bc-software-card">';
    html += '<div class="bc-sw-header">';
    html += '<div class="bc-sw-icon-box">' + icon + '</div>';
    html += '<div class="bc-sw-title-area">';
    html += '<div class="bc-sw-name">' + escapeHtml(item.name || '') + '</div>';
    html += '<span class="bc-sw-platform-badge">' + platformBadge + '</span>' + sourceBadge;
    html += '<div class="bc-sw-developer">' + escapeHtml(item.developer_name || '') + '</div>';
    html += '</div></div>';
    html += '<div class="bc-sw-summary">' + escapeHtml(item.summary || '') + '</div>';
    html += tags;
    html += '<div class="bc-sw-footer">';
    html += '<div class="bc-sw-rating"><span class="bc-sw-star">★</span><span class="bc-sw-rating-text">' + rating.toFixed(1) + '</span></div>';
    html += '<div class="bc-sw-downloads"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>' + formatNumber(item.download_count || 0) + '</div>';
    html += '</div></a>';
    return html;
}

/**
 * 渲染软件卡片 V2 HTML（搜索页用，.bc-card-v2 结构）
 */
function renderSoftwareCardV2(item) {
    var icon = item.icon ? '<img src="' + escapeHtml(item.icon) + '" alt="">' : escapeHtml(item.name ? item.name.charAt(0) : 'S');
    var platformBadge = platformLabels[item.platform] || '其他';
    var sourceBadge = item.has_source_code ? '<span class="bc-sw-source-badge">含源码</span>' : '';
    var rating = parseFloat(item.avg_rating || 0);

    var html = '<a href="' + BOXCODE_BASE_URL + '/software/' + (item.slug || item.id) + '" class="bc-card-v2">';
    html += '<div class="bc-card-v2-icon">' + icon + '</div>';
    html += '<div class="bc-card-v2-body">';
    html += '<div class="bc-card-v2-name">' + escapeHtml(item.name || '') + '</div>';
    html += '<div class="bc-card-v2-badges">';
    html += '<span class="bc-card-v2-platform">' + platformBadge + '</span>' + sourceBadge;
    html += '</div>';
    html += '<div class="bc-card-v2-developer">' + escapeHtml(item.developer_name || '') + '</div>';
    html += '<div class="bc-card-v2-summary">' + escapeHtml(item.summary || '') + '</div>';
    html += '<div class="bc-card-v2-footer">';
    html += '<span class="bc-card-v2-rating">★ ' + rating.toFixed(1) + '</span>';
    html += '<span class="bc-card-v2-downloads">' + formatNumber(item.download_count || 0) + ' 下载</span>';
    html += '</div>';
    html += '</div></a>';
    return html;
}

/**
 * 渲染软件卡片 HTML（分类/标签页用，.bc-sw-card 结构）
 */
function renderSwCard(item) {
    var icon = item.icon ? '<img src="' + escapeHtml(item.icon) + '" alt="">' : escapeHtml(item.name ? item.name.charAt(0) : 'S');
    var platformBadge = platformLabels[item.platform] || '其他';
    var sourceBadge = item.has_source_code ? '<span class="bc-sw-source-badge">含源码</span>' : '';
    var tags = '';
    if (item.tags && item.tags.length) {
        tags = '<div class="bc-sw-tags">';
        item.tags.forEach(function(t) { tags += '<span class="bc-sw-tag">' + escapeHtml(t.name || t) + '</span>'; });
        tags += '</div>';
    }
    var rating = parseFloat(item.avg_rating || 0);

    var html = '<a href="' + BOXCODE_BASE_URL + '/software/' + (item.slug || item.id) + '" class="bc-sw-card">';
    html += '<div class="bc-sw-card-icon">' + icon + '</div>';
    html += '<div class="bc-sw-card-body">';
    html += '<div class="bc-sw-card-name">' + escapeHtml(item.name || '') + '</div>';
    html += '<div class="bc-sw-card-badges">';
    html += '<span class="bc-sw-card-platform">' + platformBadge + '</span>' + sourceBadge;
    html += '</div>';
    html += '<div class="bc-sw-card-developer">' + escapeHtml(item.developer_name || '') + '</div>';
    html += '<div class="bc-sw-card-summary">' + escapeHtml(item.summary || '') + '</div>';
    html += tags;
    html += '<div class="bc-sw-card-footer">';
    html += '<span class="bc-sw-card-rating">★ ' + rating.toFixed(1) + '</span>';
    html += '<span class="bc-sw-card-downloads">' + formatNumber(item.download_count || 0) + ' 下载</span>';
    html += '</div>';
    html += '</div></a>';
    return html;
}

/**
 * 渲染骨架屏加载态
 */
function renderSkeleton(count) {
    var html = '';
    for (var i = 0; i < count; i++) {
        html += '<div class="bc-software-card"><div class="bc-sw-header"><div class="bc-skeleton" style="width:40px;height:40px;border-radius:8px"></div><div style="flex:1"><div class="bc-skeleton" style="width:60%;height:14px;margin-bottom:6px"></div><div class="bc-skeleton" style="width:40%;height:12px"></div></div></div><div class="bc-skeleton" style="width:100%;height:12px;margin:10px 0"></div><div class="bc-skeleton" style="width:80%;height:12px"></div></div>';
    }
    return html;
}

/**
 * 渲染分页 HTML
 * @param {number} totalPages 总页数
 * @param {number} currentPage 当前页
 * @param {string} callbackFn 点击回调函数名
 */
function renderPagination(totalPages, currentPage, callbackFn) {
    var el = document.getElementById('pagination');
    if (!el || totalPages <= 1) {
        if (el) el.innerHTML = '';
        return;
    }

    var html = '';

    /* 上一页 */
    if (currentPage > 1) {
        html += '<a href="javascript:;" onclick="' + callbackFn + '(' + (currentPage - 1) + ')">&laquo;</a>';
    } else {
        html += '<span class="disabled">&laquo;</span>';
    }

    /* 页码 */
    var start = Math.max(1, currentPage - 2);
    var end = Math.min(totalPages, currentPage + 2);

    if (start > 1) {
        html += '<a href="javascript:;" onclick="' + callbackFn + '(1)">1</a>';
        if (start > 2) html += '<span class="disabled">...</span>';
    }

    for (var i = start; i <= end; i++) {
        if (i === currentPage) {
            html += '<span class="active">' + i + '</span>';
        } else {
            html += '<a href="javascript:;" onclick="' + callbackFn + '(' + i + ')">' + i + '</a>';
        }
    }

    if (end < totalPages) {
        if (end < totalPages - 1) html += '<span class="disabled">...</span>';
        html += '<a href="javascript:;" onclick="' + callbackFn + '(' + totalPages + ')">' + totalPages + '</a>';
    }

    /* 下一页 */
    if (currentPage < totalPages) {
        html += '<a href="javascript:;" onclick="' + callbackFn + '(' + (currentPage + 1) + ')">&raquo;</a>';
    } else {
        html += '<span class="disabled">&raquo;</span>';
    }

    el.innerHTML = html;
}
