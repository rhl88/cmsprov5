@extends('cmsprohome::layouts.home')

@section('title', '友情链接 - CMSPRO[思普科创]')

@section('content')
<div class="page-banner" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <h1>友情链接</h1>
    <p>合作伙伴与行业友链</p>
</div>

<div class="section">
    <div class="section-inner" style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
        @if(count($groups) > 0 || count($ungroupedLinks) > 0)
            {{-- 按分组显示 --}}
            @foreach($groups as $group)
                @if(count($group['links']) > 0)
                <div class="friendlink-group" style="margin-bottom: 40px;">
                    <div class="group-header" style="
                        border-left: 4px solid var(--primary);
                        padding-left: 16px;
                        margin-bottom: 24px;
                    ">
                        <h2 style="
                            margin: 0;
                            font-size: 22px;
                            color: #333;
                            font-weight: 600;
                        ">{{ $group['name'] }}</h2>
                        @if(!empty($group['description']))
                        <p style="
                            margin: 8px 0 0 0;
                            color: #999;
                            font-size: 14px;
                        ">{{ $group['description'] }}</p>
                        @endif
                    </div>

                    <div class="links-grid" style="
                        display: grid;
                        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                        gap: 16px;
                    ">
                        @foreach($group['links'] as $link)
                        <a href="{{ $link['url'] }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="friendlink-card"
                           style="
                               display: flex;
                               align-items: center;
                               padding: 16px 20px;
                               background: #fff;
                               border: 1px solid #e8e8e8;
                               border-radius: 8px;
                               text-decoration: none;
                               transition: all 0.3s ease;
                               box-shadow: 0 2px 4px rgba(0,0,0,0.04);
                           "
                           onmouseover="
                               this.style.borderColor='var(--primary)';
                               this.style.boxShadow='0 4px 12px rgba(37,99,235,0.15)';
                               this.style.transform='translateY(-2px)'
                           "
                           onmouseout="
                               this.style.borderColor='#e8e8e8';
                               this.style.boxShadow='0 2px 4px rgba(0,0,0,0.04)';
                               this.style.transform='translateY(0)'
                           ">
                            @if(!empty($link['logo']))
                            <img src="{{ $link['logo'] }}"
                                 alt="{{ $link['title'] }}"
                                 style="
                                     width: 32px;
                                     height: 32px;
                                     object-fit: cover;
                                     border-radius: 6px;
                                     margin-right: 12px;
                                 "
                            />
                            @endif
                            <div class="link-info" style="flex: 1; min-width: 0;">
                                <div class="link-title" style="
                                    font-size: 15px;
                                    font-weight: 500;
                                    color: #333;
                                    margin-bottom: 4px;
                                    overflow: hidden;
                                    text-overflow: ellipsis;
                                    white-space: nowrap;
                                ">{{ $link['title'] }}</div>
                                @if(!empty($link['description']))
                                <div class="link-desc" style="
                                    font-size: 13px;
                                    color: #999;
                                    overflow: hidden;
                                    text-overflow: ellipsis;
                                    white-space: nowrap;
                                ">{{ $link['description'] }}</div>
                                @endif
                            </div>
                            <svg style="
                                width: 16px;
                                height: 16px;
                                color: #ccc;
                                flex-shrink: 0;
                                margin-left: 8px;
                            " fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif
            @endforeach

            {{-- 未分组链接 --}}
            @if(count($ungroupedLinks) > 0)
            <div class="friendlink-group" style="margin-bottom: 40px;">
                <div class="group-header" style="
                    border-left: 4px solid var(--primary);
                    padding-left: 16px;
                    margin-bottom: 24px;
                ">
                    <h2 style="
                        margin: 0;
                        font-size: 22px;
                        color: #333;
                        font-weight: 600;
                    ">其他链接</h2>
                </div>

                <div class="links-grid" style="
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                    gap: 16px;
                ">
                    @foreach($ungroupedLinks as $link)
                    <a href="{{ $link['url'] }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="friendlink-card"
                       style="
                           display: flex;
                           align-items: center;
                           padding: 16px 20px;
                           background: #fff;
                           border: 1px solid #e8e8e8;
                           border-radius: 8px;
                           text-decoration: none;
                           transition: all 0.3s ease;
                           box-shadow: 0 2px 4px rgba(0,0,0,0.04);
                       "
                       onmouseover="
                           this.style.borderColor='var(--primary)';
                           this.style.boxShadow='0 4px 12px rgba(37,99,235,0.15)';
                           this.style.transform='translateY(-2px)'
                       "
                       onmouseout="
                           this.style.borderColor='#e8e8e8';
                           this.style.boxShadow='0 2px 4px rgba(0,0,0,0.04)';
                           this.style.transform='translateY(0)'
                       ">
                        @if(!empty($link['logo']))
                        <img src="{{ $link['logo'] }}"
                             alt="{{ $link['title'] }}"
                             style="
                                 width: 32px;
                                 height: 32px;
                                 object-fit: cover;
                                 border-radius: 6px;
                                 margin-right: 12px;
                             "
                        />
                        @endif
                        <div class="link-info" style="flex: 1; min-width: 0;">
                            <div class="link-title" style="
                                font-size: 15px;
                                font-weight: 500;
                                color: #333;
                                margin-bottom: 4px;
                                overflow: hidden;
                                text-overflow: ellipsis;
                                white-space: nowrap;
                            ">{{ $link['title'] }}</div>
                            @if(!empty($link['description']))
                            <div class="link-desc" style="
                                font-size: 13px;
                                color: #999;
                                overflow: hidden;
                                text-overflow: ellipsis;
                                white-space: nowrap;
                            ">{{ $link['description'] }}</div>
                            @endif
                        </div>
                        <svg style="
                            width: 16px;
                            height: 16px;
                            color: #ccc;
                            flex-shrink: 0;
                            margin-left: 8px;
                        " fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        @else
        <div class="empty-state" style="
            text-align: center;
            padding: 80px 20px;
            color: #999;
        ">
            <svg style="
                width: 64px;
                height: 64px;
                margin: 0 auto 16px;
                color: #ddd;
            " fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
            </svg>
            <p style="font-size: 16px; margin: 0;">暂无友情链接</p>
        </div>
        @endif
    </div>

{{-- 友情链接申请表单 --}}
<div class="apply-section" style="
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    padding: 60px 20px;
    margin-top: 40px;
">
    <div style="max-width: 800px; margin: 0 auto;">
        <div class="apply-header" style="text-align: center; margin-bottom: 40px;">
            <h2 style="
                font-size: 28px;
                color: #333;
                margin: 0 0 12px 0;
                font-weight: 600;
            ">申请友情链接</h2>
            <p style="
                font-size: 16px;
                color: #666;
                margin: 0;
            ">欢迎交换友情链接，提交申请后我们会在1-3个工作日内审核</p>
        </div>

        @if(session('success'))
        <div class="alert-success" style="
            background: #d4edda;
            color: #155724;
            padding: 16px 24px;
            border-radius: 8px;
            margin-bottom: 24px;
            border-left: 4px solid #28a745;
        ">
            {{ session('success') }}
        </div>
        @endif

        <div id="ajaxSuccessMsg" style="
            display:none;
            background: #d4edda;
            color: #155724;
            padding: 16px 24px;
            border-radius: 8px;
            margin-bottom: 24px;
            border-left: 4px solid #28a745;
        ">
            申请已提交成功！我们会在1-3个工作日内审核。
        </div>

        @if($errors->any())
        <div class="alert-error" style="
            background: #f8d7da;
            color: #721c24;
            padding: 16px 24px;
            border-radius: 8px;
            margin-bottom: 24px;
            border-left: 4px solid #dc3545;
        ">
            {{ $errors->first() }}
        </div>
        @endif

        <form action="{{ url('/friendlinks/apply') }}" method="POST" style="
            background: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        ">
            @csrf

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
                <div class="form-group">
                    <label for="title" style="
                        display: block;
                        font-size: 14px;
                        font-weight: 500;
                        color: #333;
                        margin-bottom: 8px;
                    ">
                        网站标题 <span style="color: #dc3545;">*</span>
                    </label>
                    <input type="text"
                           id="title"
                           name="title"
                           value="{{ old('title') }}"
                           required
                           maxlength="100"
                           placeholder="请输入网站名称"
                           style="
                               width: 100%;
                               padding: 12px 16px;
                               border: 1px solid #ddd;
                               border-radius: 6px;
                               font-size: 14px;
                               transition: border-color 0.3s;
                               box-sizing: border-box;
                           "
                           onfocus="this.style.borderColor='var(--primary)'"
                           onblur="this.style.borderColor='#ddd'"
                    />
                    @if($errors->has('title'))
                    <span style="color: #dc3545; font-size: 13px; margin-top: 4px; display: block;">{{ $errors->first('title') }}</span>
                    @endif
                </div>

                <div class="form-group">
                    <label for="url" style="
                        display: block;
                        font-size: 14px;
                        font-weight: 500;
                        color: #333;
                        margin-bottom: 8px;
                    ">
                        网站地址 <span style="color: #dc3545;">*</span>
                    </label>
                    <input type="url"
                           id="url"
                           name="url"
                           value="{{ old('url') }}"
                           required
                           maxlength="500"
                           placeholder="https://example.com"
                           style="
                               width: 100%;
                               padding: 12px 16px;
                               border: 1px solid #ddd;
                               border-radius: 6px;
                               font-size: 14px;
                               transition: border-color 0.3s;
                               box-sizing: border-box;
                           "
                           onfocus="this.style.borderColor='var(--primary)'"
                           onblur="this.style.borderColor='#ddd'"
                    />
                    @if($errors->has('url'))
                    <span style="color: #dc3545; font-size: 13px; margin-top: 4px; display: block;">{{ $errors->first('url') }}</span>
                    @endif
                </div>
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">
                <div class="form-group">
                    <label for="logo" style="
                        display: block;
                        font-size: 14px;
                        font-weight: 500;
                        color: #333;
                        margin-bottom: 8px;
                    ">
                        网站 Logo（可选）
                    </label>
                    <input type="url"
                           id="logo"
                           name="logo"
                           value="{{ old('logo') }}"
                           maxlength="500"
                           placeholder="https://example.com/logo.png"
                           style="
                               width: 100%;
                               padding: 12px 16px;
                               border: 1px solid #ddd;
                               border-radius: 6px;
                               font-size: 14px;
                               transition: border-color 0.3s;
                               box-sizing: border-box;
                           "
                           onfocus="this.style.borderColor='var(--primary)'"
                           onblur="this.style.borderColor='#ddd'"
                    />
                    @if($errors->has('logo'))
                    <span style="color: #dc3545; font-size: 13px; margin-top: 4px; display: block;">{{ $errors->first('logo') }}</span>
                    @endif
                </div>

                <div class="form-group">
                    <label for="contact_email" style="
                        display: block;
                        font-size: 14px;
                        font-weight: 500;
                        color: #333;
                        margin-bottom: 8px;
                    ">
                        联系邮箱（可选）
                    </label>
                    <input type="email"
                           id="contact_email"
                           name="contact_email"
                           value="{{ old('contact_email') }}"
                           maxlength="100"
                           placeholder="your@email.com"
                           style="
                               width: 100%;
                               padding: 12px 16px;
                               border: 1px solid #ddd;
                               border-radius: 6px;
                               font-size: 14px;
                               transition: border-color 0.3s;
                               box-sizing: border-box;
                           "
                           onfocus="this.style.borderColor='var(--primary)'"
                           onblur="this.style.borderColor='#ddd'"
                    />
                    @if($errors->has('contact_email'))
                    <span style="color: #dc3545; font-size: 13px; margin-top: 4px; display: block;">{{ $errors->first('contact_email') }}</span>
                    @endif
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 24px;">
                <label for="group_id" style="
                    display: block;
                    font-size: 14px;
                    font-weight: 500;
                    color: #333;
                    margin-bottom: 8px;
                ">
                    所属分类（可选）
                </label>
                <select id="group_id"
                        name="group_id"
                        style="
                            width: 100%;
                            padding: 12px 16px;
                            border: 1px solid #ddd;
                            border-radius: 6px;
                            font-size: 14px;
                            transition: border-color 0.3s;
                            box-sizing: border-box;
                            background: #fff;
                            cursor: pointer;
                        "
                        onfocus="this.style.borderColor='var(--primary)'"
                        onblur="this.style.borderColor='#ddd'"
                >
                    <option value="">请选择分类</option>
                    @foreach($allGroups as $group)
                    <option value="{{ $group['id'] }}" {{ old('group_id') == $group['id'] ? 'selected' : '' }}>{{ $group['name'] }}</option>
                    @endforeach
                </select>
                @if($errors->has('group_id'))
                <span style="color: #dc3545; font-size: 13px; margin-top: 4px; display: block;">{{ $errors->first('group_id') }}</span>
                @endif
            </div>

            <div class="form-group" style="margin-bottom: 32px;">
                <label for="description" style="
                    display: block;
                    font-size: 14px;
                    font-weight: 500;
                    color: #333;
                    margin-bottom: 8px;
                ">
                    网站简介（可选）
                </label>
                <textarea id="description"
                          name="description"
                          maxlength="255"
                          rows="4"
                          placeholder="请简要描述您的网站内容..."
                          style="
                              width: 100%;
                              padding: 12px 16px;
                              border: 1px solid #ddd;
                              border-radius: 6px;
                              font-size: 14px;
                              transition: border-color 0.3s;
                              box-sizing: border-box;
                              resize: vertical;
                              font-family: inherit;
                          "
                          onfocus="this.style.borderColor='var(--primary)'"
                          onblur="this.style.borderColor='#ddd'"
                >{{ old('description') }}</textarea>
                @if($errors->has('description'))
                <span style="color: #dc3545; font-size: 13px; margin-top: 4px; display: block;">{{ $errors->first('description') }}</span>
                @endif
            </div>

            <div class="form-actions" style="text-align: center;">
                <button type="button" id="applyBtn"
                        style="
                            background: var(--primary);
                            color: #fff;
                            border: none;
                            padding: 14px 48px;
                            border-radius: 6px;
                            font-size: 16px;
                            font-weight: 500;
                            cursor: pointer;
                            transition: all 0.3s ease;
                            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
                        "
                        onmouseover="
                            this.style.opacity='0.9';
                            this.style.transform='translateY(-1px)'
                        "
                        onmouseout="
                            this.style.opacity='1';
                            this.style.transform='translateY(0)'
                        "
                >提交申请</button>
            </div>
        </form>
    </div>
</div>

{{-- 滑块验证码弹窗 --}}
<div id="captchaModal" style="
    display:none;
    position:fixed;
    top:0;left:0;right:0;bottom:0;
    background:rgba(0,0,0,0.5);
    z-index:9999;
    justify-content:center;
    align-items:center;
">
    <div style="
        background:#fff;
        border-radius:12px;
        padding:24px;
        box-shadow:0 8px 32px rgba(0,0,0,0.2);
        position:relative;
        max-width:340px;
        width:90%;
    ">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <span style="font-size:16px;font-weight:600;color:#333;">请完成安全验证</span>
            <span id="captchaClose" style="cursor:pointer;font-size:20px;color:#999;line-height:1;">&times;</span>
        </div>
        <div id="captchaContent" style="position:relative;overflow:hidden;border-radius:6px;border:1px solid #e8e8e8;">
            <span style="color:#999;">加载中...</span>
        </div>
        <div id="sliderTrack" style="
            margin-top:12px;
            background:#e2e8f0;
            height:40px;
            border-radius:20px;
            position:relative;
            user-select:none;
            overflow:hidden;
        ">
            <span id="sliderHint" style="
                position:absolute;
                top:50%;left:50%;
                transform:translate(-50%,-50%);
                color:#94a3b8;
                font-size:13px;
                pointer-events:none;
                white-space:nowrap;
            ">拖动滑块完成拼图</span>
            <div id="sliderThumb" style="
                width:40px;height:36px;
                background:#2563eb;
                border-radius:18px;
                position:absolute;
                top:2px;left:0;
                cursor:grab;
                display:flex;
                align-items:center;
                justify-content:center;
                transition:background 0.2s;
                z-index:2;
            ">
                <svg width="18" height="18" fill="none" stroke="#fff" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </div>
        </div>
        <div id="captchaMsg" style="text-align:center;margin-top:10px;font-size:13px;min-height:20px;"></div>
    </div>
</div>

<script>
(function(){
    var captchaKey = '';
    var sliderX = 0;
    var dragging = false;
    var startX = 0;
    var thumbStartLeft = 0;

    // 点击提交按钮 → 弹出滑块验证码
    document.getElementById('applyBtn').addEventListener('click', function(){
        // 简单前端校验
        var form = document.querySelector('form[action*="friendlinks/apply"]');
        var title = form.querySelector('[name="title"]').value.trim();
        var url = form.querySelector('[name="url"]').value.trim();
        if(!title || !url){
            alert('请填写必填项（网站标题和地址）');
            return;
        }
        openCaptchaModal();
    });

    // 关闭弹窗
    document.getElementById('captchaClose').addEventListener('click', closeCaptchaModal);
    document.getElementById('captchaModal').addEventListener('click', function(e){
        if(e.target === this) closeCaptchaModal();
    });

    function openCaptchaModal(){
        document.getElementById('captchaModal').style.display = 'flex';
        document.getElementById('captchaMsg').textContent = '';
        document.getElementById('captchaMsg').style.color = '';
        loadCaptcha();
    }

    function closeCaptchaModal(){
        document.getElementById('captchaModal').style.display = 'none';
    }

    // 加载滑块验证码
    function loadCaptcha(){
        document.getElementById('captchaContent').innerHTML = '<span style="color:#999;">加载中...</span>';
        document.getElementById('sliderThumb').style.left = '0px';
        document.getElementById('sliderHint').textContent = '拖动滑块完成拼图';
        sliderX = 0;

        fetch('{{ url("/api/captcha/generate") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ driver: 'slider' })
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if(res.code === 0){
                captchaKey = res.data.key;
                renderSlider(res.data);
            } else {
                document.getElementById('captchaContent').innerHTML = '<span style="color:#ef4444;">加载失败</span>';
            }
        })
        .catch(function(){
            document.getElementById('captchaContent').innerHTML = '<span style="color:#ef4444;">请求失败</span>';
        });
    }

    function renderSlider(data){
        var html = '<div style="position:relative;">' +
            '<img src="' + data.bg_image + '" style="width:100%;display:block;border-radius:4px;" id="sliderBg">' +
            '<img id="sliderPiece" src="' + data.slider_image + '" style="position:absolute;top:' + data.slider_y + 'px;left:0;height:auto;width:auto;">' +
            '</div>';
        document.getElementById('captchaContent').innerHTML = html;

        // 等背景图加载完成后，按实际显示尺寸等比校正滑块位置
        var bgImg = document.getElementById('sliderBg');
        if(bgImg.complete){
            correctSliderPosition(bgImg, data);
        } else {
            bgImg.onload = function(){ correctSliderPosition(this, data); };
        }
        initSliderDrag();
    }

    function correctSliderPosition(bgImg, data){
        var piece = document.getElementById('sliderPiece');
        if(!piece || !bgImg.naturalWidth) return;
        var ratio = bgImg.clientWidth / bgImg.naturalWidth;
        piece.style.top = Math.round(data.slider_y * ratio) + 'px';
    }

    function initSliderDrag(){
        var thumb = document.getElementById('sliderThumb');
        var track = document.getElementById('sliderTrack');
        var piece = document.getElementById('sliderPiece');

        var maxLeft = track.offsetWidth - 44;

        thumb.onmousedown = function(e){
            dragging = true;
            startX = e.pageX;
            thumbStartLeft = parseInt(thumb.style.left) || 0;
            thumb.style.cursor = 'grabbing';
            e.preventDefault();
        };

        document.onmousemove = function(e){
            if(!dragging) return;
            var delta = e.pageX - startX;
            var newLeft = Math.max(0, Math.min(maxLeft, thumbStartLeft + delta));
            thumb.style.left = newLeft + 'px';
            sliderX = newLeft;
            if(piece) piece.style.left = newLeft + 'px';
            document.getElementById('sliderHint').textContent = '';
        };

        // 拖拽完成后直接提交表单，由后端统一校验验证码
        document.onmouseup = function(){
            if(!dragging) return;
            dragging = false;
            thumb.style.cursor = 'grab';
            if(sliderX > 5){
                document.getElementById('captchaMsg').textContent = '正在提交...';
                document.getElementById('captchaMsg').style.color = '#2563eb';
                submitForm();
            }
        };
    }

    // 提交表单（带验证码参数，后端统一校验）
    function submitForm(){
        var form = document.querySelector('form[action*="friendlinks/apply"]');
        var formData = new FormData(form);
        formData.append('captcha_key', captchaKey);
        formData.append('captcha_answer', String(sliderX));

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if(res.code === 0){
                closeCaptchaModal();
                window.location.href = '{{ url("/friendlinks") }}?success=1';
            } else {
                document.getElementById('captchaMsg').textContent = res.message || '提交失败';
                document.getElementById('captchaMsg').style.color = '#ef4444';
                setTimeout(loadCaptcha, 1500);
            }
        })
        .catch(function(){
            document.getElementById('captchaMsg').textContent = '提交失败，请重试';
            document.getElementById('captchaMsg').style.color = '#ef4444';
        });
    }

    // 检测 URL 中的成功参数（AJAX 提交成功后跳转回来）
    if(new URLSearchParams(window.location.search).get('success') === '1'){
        var msg = document.getElementById('ajaxSuccessMsg');
        if(msg) msg.style.display = 'block';
        // 清除 URL 参数，避免刷新重复显示
        if(window.history.replaceState){
            window.history.replaceState(null, '', window.location.pathname);
        }
    }
})();
</script>

@endsection
