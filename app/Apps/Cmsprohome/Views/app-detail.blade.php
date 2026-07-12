@extends('cmsprohome::layouts.home')

@section('title', $app->name . ' - 应用展示 - CMSPRO[思普科创]')

@section('content')
<div class="page-banner" style="padding: 80px 24px 40px;">
    <h1 style="font-size: 28px;">{{ $app->name }}</h1>
    <p>{{ $app->description }}</p>
</div>

<div class="breadcrumb">
    <a href="{{ url('/') }}">首页</a><span>/</span><a href="{{ url('/apps') }}">应用展示</a><span>/</span>{{ $app->name }}
</div>

<div class="article-detail">
    <div class="app-detail-header" style="position:relative;">
        @if($app->developer)
        <div style="position:absolute;top:0;right:0;display:flex;align-items:center;gap:8px;padding: 8px;">
            <a href="{{ url('/developer/' . $app->developer->username) }}" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--text-secondary);font-size:14px;transition:color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-secondary)'">
                @if($app->developer->avatar)
                <img src="{{ $app->developer->avatar }}" alt="{{ $app->developer->company ?: $app->developer->username }}" style="width:28px;height:28px;border-radius:50%;object-fit:cover;border:1px solid var(--border);">
                @else
                <span style="width:28px;height:28px;border-radius:50%;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;">{{ mb_substr($app->developer->company ?: $app->developer->username, 0, 1) }}</span>
                @endif
                <span>{{ $app->developer->company ?: $app->developer->username }}</span>
            </a>
            @if($app->developer->url)
            <a href="{{ $app->developer->url }}" target="_blank" rel="noopener noreferrer" style="text-decoration:none;color:var(--text-light);font-size:12px;" title="{{ $app->developer->url }}">官网</a>
            @endif
        </div>
        @endif
        <div class="app-detail-icon">
            @if($app->icon)
            <img src="{{ $app->icon }}" alt="{{ $app->name }}">
            @else
            📦
            @endif
        </div>
        <div class="app-detail-info">
            <h1>{{ $app->name }}</h1>
            <div class="app-detail-meta">
                <span>v{{ $app->latest_version ?? '1.0.0' }}</span>
                <span class="app-price">{{ $app->price == '0' || $app->price == '0.00' ? '免费' : '¥' . $app->price }}</span>
                <span>安装 {{ $app->downloads ?? 0 }}</span>
                <span style="color:#f59e0b;" title="评分">★ {{ $app->rating ? number_format($app->rating, 1) : '5.0' }}</span>
                @if($app->category)
                <span>{{ $app->category->name }}</span>
                @endif
            </div>
            <div class="app-detail-actions">
                <a href="javascript:;" class="btn btn-primary" id="btnDownload" onclick="handleDownload()">立即下载</a>
                <a href="{{ url('/apps') }}" class="btn btn-outline">返回列表</a>
            </div>
        </div>
    </div>

    <div class="detail-tabs">
        <button class="detail-tab active" onclick="switchTab('intro')">应用简介</button>
        <button class="detail-tab" onclick="switchTab('versions')">版本记录</button>
    </div>

    <div class="detail-tab-content active" id="tab-intro">
        @if($app->description)
        <div style="margin-bottom: 24px;">
            <h2 style="font-size:18px;margin-bottom:12px;">简介</h2>
            <p style="color:var(--text-secondary);line-height:1.8;">{{ $app->description }}</p>
        </div>
        @endif
        @if($app->screenshots && count($app->screenshots) > 0)
        <div style="margin-bottom: 24px;">
            <h2 style="font-size:18px;margin-bottom:12px;">应用截图</h2>
            <div style="display:flex;gap:10px;overflow-x:auto;padding-bottom:8px;">
                @foreach($app->screenshots as $index => $screenshot)
                @php
                    $fullScreenshot = $screenshot;
                    if (!preg_match('/^https?:\/\//i', $fullScreenshot)) {
                        $fullScreenshot = '//v5.cmspro.cn' . (str_starts_with($fullScreenshot, '/') ? $fullScreenshot : '/' . $fullScreenshot);
                    }
                @endphp
                <img src="{{ $fullScreenshot }}" data-src="{{ $fullScreenshot }}" data-index="{{ $index }}" alt="应用截图" style="height:160px;border-radius:6px;border:1px solid var(--border);cursor:pointer;flex-shrink:0;transition:transform 0.2s;" onclick="previewScreenshot(this)" onmouseover="this.style.transform='scale(1.03)'" onmouseout="this.style.transform='scale(1)'">
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <div class="detail-tab-content" id="tab-versions">
        @if($app->versions && $app->versions->count() > 0)
        @foreach($app->versions as $version)
        <div style="padding:16px 0;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <strong>v{{ $version->version }}</strong>
                <span style="font-size:13px;color:var(--text-light);">{{ $version->create_time }}</span>
            </div>
            @if($version->changelog)
            <p style="font-size:14px;color:var(--text-secondary);line-height:1.7;">{{ $version->changelog }}</p>
            @endif
        </div>
        @endforeach
        @else
        <div class="empty-state" style="padding:40px 24px;">
            <p>暂无版本记录</p>
        </div>
        @endif
    </div>
</div>
@endsection

@section('script')
<script>
var APP_ID = '{{ $app->app_id }}';
var APP_PRICE = '{{ $app->price }}';
var IS_FREE = {{ ($app->price == '0' || $app->price == '0.00') ? 'true' : 'false' }};
var LOGIN_URL = '{{ url("/user/login") }}';
var _pollTimer = null;

function switchTab(tabName) {
    document.querySelectorAll('.detail-tab').forEach(function(tab) {
        tab.classList.remove('active');
    });
    document.querySelectorAll('.detail-tab-content').forEach(function(content) {
        content.classList.remove('active');
    });
    event.target.classList.add('active');
    document.getElementById('tab-' + tabName).classList.add('active');
}

// 下载按钮点击处理
function handleDownload() {
    var btn = document.getElementById('btnDownload');
    if (btn.disabled) return;
    btn.disabled = true;
    btn.textContent = '检查中...';

    // 先检查登录状态和应用购买信息
    fetch('/api/home/apps/download/check?app_id=' + encodeURIComponent(APP_ID))
        .then(function(res) { return res.json(); })
        .then(function(result) {
            btn.disabled = false;
            btn.textContent = '立即下载';

            if (result.code !== 0) {
                showToast(result.message || '操作失败', 'error');
                return;
            }

            var data = result.data;
            if (!data.logged_in) {
                // 未登录，跳转登录
                showToast('请先登录', 'warning');
                setTimeout(function() { window.location.href = LOGIN_URL; }, 1000);
                return;
            }

            if (data.is_free || data.purchased) {
                // 免费应用或已购买，直接下载
                doDownload();
            } else {
                // 付费应用未购买，弹出支付弹窗
                showPayModal();
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = '立即下载';
            showToast('网络错误，请重试', 'error');
        });
}

// 执行下载
function doDownload() {
    var btn = document.getElementById('btnDownload');
    btn.disabled = true;
    btn.textContent = '下载中...';

    var form = document.createElement('form');
    form.method = 'POST';
    form.action = '/api/home/apps/' + encodeURIComponent(APP_ID) + '/download';
    var token = document.createElement('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = document.querySelector('meta[name="csrf-token"]').content;
    form.appendChild(token);
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);

    // 下载是文件响应，页面不会跳转，延迟恢复按钮
    setTimeout(function() {
        btn.disabled = false;
        btn.textContent = '立即下载';
    }, 3000);
}

// 显示支付弹窗
function showPayModal() {
    closePayModal();

    var overlay = document.createElement('div');
    overlay.id = 'payModalOverlay';
    overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:10000;display:flex;align-items:center;justify-content:center;';

    var modal = document.createElement('div');
    modal.style.cssText = 'background:#fff;border-radius:12px;padding:32px;max-width:420px;width:90%;text-align:center;position:relative;box-shadow:0 8px 30px rgba(0,0,0,0.2);';

    var closeBtn = document.createElement('div');
    closeBtn.innerHTML = '&times;';
    closeBtn.style.cssText = 'position:absolute;top:12px;right:16px;font-size:24px;cursor:pointer;color:#999;line-height:1;';
    closeBtn.onclick = function() { closePayModal(); };

    var title = document.createElement('h3');
    title.style.cssText = 'font-size:18px;margin-bottom:8px;';
    title.textContent = '购买应用';

    var priceInfo = document.createElement('p');
    priceInfo.style.cssText = 'font-size:24px;color:#f56c6c;font-weight:600;margin-bottom:20px;';
    priceInfo.textContent = '¥' + APP_PRICE;

    var channelWrap = document.createElement('div');
    channelWrap.style.cssText = 'display:flex;gap:12px;justify-content:center;margin-bottom:20px;';

    var channels = [
        { key: 'wechat', label: '微信支付' },
        { key: 'alipay', label: '支付宝' }
    ];

    channels.forEach(function(ch) {
        var chBtn = document.createElement('button');
        chBtn.style.cssText = 'padding:10px 24px;border:2px solid var(--primary, #1890ff);border-radius:8px;background:#fff;color:var(--primary, #1890ff);font-size:14px;cursor:pointer;transition:all 0.2s;';
        chBtn.textContent = ch.label;
        chBtn.onmouseover = function() { this.style.background = 'var(--primary, #1890ff)'; this.style.color = '#fff'; };
        chBtn.onmouseout = function() { this.style.background = '#fff'; this.style.color = 'var(--primary, #1890ff)'; };
        chBtn.onclick = function() { createPurchase(ch.key); };
        channelWrap.appendChild(chBtn);
    });

    var qrArea = document.createElement('div');
    qrArea.id = 'payQrArea';
    qrArea.style.cssText = 'display:none;margin-top:16px;';

    var qrImg = document.createElement('img');
    qrImg.id = 'payQrImg';
    qrImg.style.cssText = 'max-width:200px;max-height:200px;margin:0 auto;display:block;border:1px solid #eee;border-radius:8px;';

    var qrTip = document.createElement('p');
    qrTip.id = 'payQrTip';
    qrTip.style.cssText = 'font-size:13px;color:#999;margin-top:8px;';
    qrTip.textContent = '请使用微信/支付宝扫码支付';

    qrArea.appendChild(qrImg);
    qrArea.appendChild(qrTip);

    var statusArea = document.createElement('div');
    statusArea.id = 'payStatusArea';
    statusArea.style.cssText = 'display:none;margin-top:16px;';

    modal.appendChild(closeBtn);
    modal.appendChild(title);
    modal.appendChild(priceInfo);
    modal.appendChild(channelWrap);
    modal.appendChild(qrArea);
    modal.appendChild(statusArea);
    overlay.appendChild(modal);
    overlay.onclick = function(e) { if (e.target === overlay) closePayModal(); };
    document.body.appendChild(overlay);
}

// 创建购买订单
function createPurchase(channel) {
    var qrArea = document.getElementById('payQrArea');
    var qrImg = document.getElementById('payQrImg');
    var qrTip = document.getElementById('payQrTip');
    var statusArea = document.getElementById('payStatusArea');

    qrArea.style.display = 'block';
    qrImg.style.display = 'none';
    qrTip.textContent = '正在创建订单...';
    statusArea.style.display = 'none';

    fetch('/api/home/apps/purchase/create', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ app_id: APP_ID, channel: channel })
    })
    .then(function(res) { return res.json(); })
    .then(function(result) {
        if (result.code !== 0) {
            qrTip.textContent = result.message || '创建订单失败';
            return;
        }

        var data = result.data;

        // 显示支付二维码
        if (data.qr_code) {
            qrImg.src = data.qr_code;
            qrImg.style.display = 'block';
            qrTip.textContent = '请扫码支付 ¥' + APP_PRICE;
        } else if (data.pay_url) {
            qrTip.innerHTML = '<a href="' + data.pay_url + '" target="_blank" style="color:var(--primary);">点击前往支付</a>';
        } else {
            qrTip.textContent = '订单已创建，等待支付';
        }

        // 开始轮询支付状态
        startPollingStatus();
    })
    .catch(function() {
        qrTip.textContent = '网络错误，请重试';
    });
}

// 轮询支付状态
function startPollingStatus() {
    stopPolling();

    _pollTimer = setInterval(function() {
        fetch('/api/home/apps/purchase/status?app_id=' + encodeURIComponent(APP_ID))
            .then(function(res) { return res.json(); })
            .then(function(result) {
                if (result.code === 0 && result.data.purchased) {
                    stopPolling();
                    showPaySuccess();
                }
            })
            .catch(function() {});
    }, 3000);
}

function stopPolling() {
    if (_pollTimer) {
        clearInterval(_pollTimer);
        _pollTimer = null;
    }
}

// 支付成功提示
function showPaySuccess() {
    var qrArea = document.getElementById('payQrArea');
    var statusArea = document.getElementById('payStatusArea');

    qrArea.style.display = 'none';
    statusArea.style.display = 'block';
    statusArea.innerHTML = '<div style="color:#67c23a;font-size:18px;font-weight:600;margin-bottom:12px;">支付成功！</div><button onclick="closePayModal();doDownload();" style="padding:10px 32px;background:var(--primary, #1890ff);color:#fff;border:none;border-radius:8px;font-size:14px;cursor:pointer;">立即下载</button>';
}

function closePayModal() {
    stopPolling();
    var overlay = document.getElementById('payModalOverlay');
    if (overlay) {
        document.body.removeChild(overlay);
    }
}

// Toast 提示
function showToast(msg, type) {
    var colors = { success: '#67c23a', error: '#f56c6c', warning: '#e6a23c', info: '#909399' };
    var toast = document.createElement('div');
    toast.style.cssText = 'position:fixed;top:20px;left:50%;transform:translateX(-50%);padding:10px 24px;border-radius:8px;color:#fff;font-size:14px;z-index:20000;background:' + (colors[type] || colors.info) + ';box-shadow:0 4px 12px rgba(0,0,0,0.15);transition:opacity 0.3s;';
    toast.textContent = msg;
    document.body.appendChild(toast);
    setTimeout(function() { toast.style.opacity = '0'; }, 2500);
    setTimeout(function() { if (toast.parentNode) document.body.removeChild(toast); }, 3000);
}

var _previewOverlay = null;
var _currentIndex = 0;
var _allImages = [];

function previewScreenshot(img) {
    var container = img.closest('.screenshot-list, div[style*="display:flex"]') || img.parentElement;
    var imgs = container.querySelectorAll('img[data-src]');
    _allImages = [];
    imgs.forEach(function(el) { if (el.dataset.src) _allImages.push(el.dataset.src); });
    _currentIndex = parseInt(img.dataset.index) || 0;

    showPreviewOverlay();
}

function showPreviewOverlay() {
    closePreviewOverlay();

    var overlay = document.createElement('div');
    overlay.id = 'screenshotOverlay';
    overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.9);z-index:9999;display:flex;align-items:center;justify-content:center;flex-direction:column;';

    var toolbar = document.createElement('div');
    toolbar.style.cssText = 'position:absolute;top:16px;left:50%;transform:translateX(-50%);color:#fff;font-size:14px;background:rgba(0,0,0,0.5);padding:6px 20px;border-radius:20px;';
    toolbar.textContent = (_currentIndex + 1) + ' / ' + _allImages.length;

    var bigImg = document.createElement('img');
    bigImg.id = 'screenshotBigImg';
    bigImg.src = _allImages[_currentIndex];
    bigImg.style.cssText = 'max-width:90%;max-height:85vh;border-radius:8px;box-shadow:0 4px 30px rgba(0,0,0,0.5);user-select:none;-webkit-user-drag:none;';

    var prevBtn = document.createElement('div');
    prevBtn.innerHTML = '&#10094;';
    prevBtn.style.cssText = 'position:absolute;left:20px;top:50%;transform:translateY(-50%);width:48px;height:48px;background:rgba(255,255,255,0.15);color:#fff;font-size:24px;display:flex;align-items:center;justify-content:center;border-radius:50%;cursor:pointer;transition:background 0.2s;user-select:none;';
    prevBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
    prevBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.15)'; };
    prevBtn.onclick = function(e) { e.stopPropagation(); goPrev(); };

    var nextBtn = document.createElement('div');
    nextBtn.innerHTML = '&#10095;';
    nextBtn.style.cssText = 'position:absolute;right:20px;top:50%;transform:translateY(-50%);width:48px;height:48px;background:rgba(255,255,255,0.15);color:#fff;font-size:24px;display:flex;align-items:center;justify-content:center;border-radius:50%;cursor:pointer;transition:background 0.2s;user-select:none;';
    nextBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
    nextBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.15)'; };
    nextBtn.onclick = function(e) { e.stopPropagation(); goNext(); };

    var closeBtn = document.createElement('div');
    closeBtn.innerHTML = '&times;';
    closeBtn.style.cssText = 'position:absolute;top:16px;right:20px;width:36px;height:36px;background:rgba(255,255,255,0.15);color:#fff;font-size:22px;display:flex;align-items:center;justify-content:center;border-radius:50%;cursor:pointer;transition:background 0.2s;user-select:none;line-height:1;';
    closeBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
    closeBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.15)'; };
    closeBtn.onclick = function(e) { e.stopPropagation(); closePreviewOverlay(); };

    overlay.appendChild(toolbar);
    overlay.appendChild(prevBtn);
    overlay.appendChild(nextBtn);
    overlay.appendChild(closeBtn);
    overlay.appendChild(bigImg);
    overlay.onclick = function(e) { if (e.target === overlay) closePreviewOverlay(); };
    document.body.appendChild(overlay);
    _previewOverlay = overlay;

    document.addEventListener('keydown', handleKeyNav);
}

function updatePreviewImage() {
    var bigImg = document.getElementById('screenshotBigImg');
    var toolbar = _previewOverlay ? _previewOverlay.querySelector('div:first-child') : null;
    if (bigImg && _allImages[_currentIndex]) {
        bigImg.src = _allImages[_currentIndex];
    }
    if (toolbar) {
        toolbar.textContent = (_currentIndex + 1) + ' / ' + _allImages.length;
    }
}

function goPrev() {
    if (_allImages.length <= 1) return;
    _currentIndex = (_currentIndex - 1 + _allImages.length) % _allImages.length;
    updatePreviewImage();
}

function goNext() {
    if (_allImages.length <= 1) return;
    _currentIndex = (_currentIndex + 1) % _allImages.length;
    updatePreviewImage();
}

function handleKeyNav(e) {
    if (!_previewOverlay) return;
    if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); goPrev(); }
    if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); goNext(); }
    if (e.key === 'Escape') { closePreviewOverlay(); }
}

function closePreviewOverlay() {
    if (_previewOverlay) {
        document.body.removeChild(_previewOverlay);
        _previewOverlay = null;
    }
    document.removeEventListener('keydown', handleKeyNav);
}
</script>
@endsection
