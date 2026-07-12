@extends('cmsprowebsite::layouts.home')

@section('title', '联系我们')

@section('styles')
<style>
.page-banner {
    background: linear-gradient(135deg, #1e3a5f 0%, #1e40af 100%);
    padding: 80px 0 60px;
    text-align: center;
    color: #fff;
}
.page-banner h1 {
    font-size: 36px;
    font-weight: 700;
    margin-bottom: 16px;
}
.page-banner .breadcrumb {
    font-size: 14px;
    opacity: 0.8;
}
.page-banner .breadcrumb a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
}
.page-banner .breadcrumb a:hover {
    color: #fff;
}
.page-banner .breadcrumb span {
    margin: 0 8px;
    opacity: 0.6;
}

.section {
    padding: 60px 0;
}
.section-gray {
    background: var(--bg-gray, #f8fafc);
}
.container {
    max-width: var(--max-width, 1200px);
    margin: 0 auto;
    padding: 0 20px;
}

/* 联系信息卡片 */
.contact-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
    margin-bottom: 60px;
}
.contact-info-card {
    background: #fff;
    border-radius: var(--radius, 8px);
    padding: 32px 24px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
}
.contact-info-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.contact-info-icon {
    width: 56px;
    height: 56px;
    margin: 0 auto 16px;
    background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary, #1e40af);
}
.contact-info-card h4 {
    font-size: 15px;
    font-weight: 600;
    color: var(--text, #1e293b);
    margin-bottom: 8px;
}
.contact-info-card p {
    font-size: 14px;
    color: #64748b;
    line-height: 1.5;
    word-break: break-all;
}

/* 表单区域 */
.contact-form-wrapper {
    display: flex;
    gap: 60px;
}
.contact-form {
    flex: 1;
}
.contact-form h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--text, #1e293b);
    margin-bottom: 8px;
}
.contact-form .form-subtitle {
    font-size: 15px;
    color: #64748b;
    margin-bottom: 30px;
}

/* 提示信息 */
.alert {
    padding: 14px 20px;
    border-radius: var(--radius, 8px);
    font-size: 14px;
    margin-bottom: 24px;
}
.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}
.alert-error {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    font-size: 14px;
    font-weight: 500;
    color: var(--text, #1e293b);
    margin-bottom: 8px;
}
.form-group label .required {
    color: #ef4444;
    margin-left: 2px;
}
.form-control {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 8px);
    font-size: 14px;
    color: var(--text, #1e293b);
    background: #fff;
    transition: border-color 0.3s, box-shadow 0.3s;
    box-sizing: border-box;
}
.form-control:focus {
    outline: none;
    border-color: var(--primary, #1e40af);
    box-shadow: 0 0 0 3px rgba(30, 64, 175, 0.1);
}
.form-control.error {
    border-color: #ef4444;
}
textarea.form-control {
    min-height: 140px;
    resize: vertical;
}
.form-error {
    font-size: 13px;
    color: #ef4444;
    margin-top: 6px;
}

.submit-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 36px;
    background: var(--primary, #1e40af);
    color: #fff;
    border: none;
    border-radius: var(--radius, 8px);
    font-size: 16px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.3s;
}
.submit-btn:hover {
    background: var(--primary-light, #3b82f6);
}

/* 地图占位 */
.map-placeholder {
    flex: 0 0 400px;
    height: 460px;
    background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
    border-radius: var(--radius, 8px);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--primary, #1e40af);
}
.map-placeholder svg {
    margin-bottom: 12px;
}
.map-placeholder p {
    font-size: 15px;
    opacity: 0.7;
}

@media (max-width: 768px) {
    .contact-cards {
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }
    .contact-form-wrapper {
        flex-direction: column;
        gap: 30px;
    }
    .map-placeholder {
        flex: none;
        width: 100%;
        height: 250px;
    }
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>
@endsection

@section('content')
<!-- 页面横幅 -->
<div class="page-banner">
    <div class="container">
        <h1>联系我们</h1>
        <div class="breadcrumb">
            <a href="{{ url('/') }}">首页</a>
            <span>›</span>
            联系我们
        </div>
    </div>
</div>

<!-- 联系信息卡片 -->
<div class="section">
    <div class="container">
        <div class="contact-cards">
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                    </svg>
                </div>
                <h4>联系电话</h4>
                <p>{{ $contactInfo['phone'] ?? '暂未设置' }}</p>
            </div>
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                    </svg>
                </div>
                <h4>电子邮箱</h4>
                <p>{{ $contactInfo['email'] ?? '暂未设置' }}</p>
            </div>
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                    </svg>
                </div>
                <h4>公司地址</h4>
                <p>{{ $contactInfo['address'] ?? '暂未设置' }}</p>
            </div>
            <div class="contact-info-card">
                <div class="contact-info-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h4>工作时间</h4>
                <p>{{ $contactInfo['work_time'] ?? '周一至周五 9:00-18:00' }}</p>
            </div>
        </div>
    </div>
</div>

<!-- 在线留言 + 地图 -->
<div class="section section-gray">
    <div class="container">
        <div class="contact-form-wrapper">
            <div class="contact-form">
                <h2>在线留言</h2>
                <p class="form-subtitle">请填写以下信息，我们将尽快与您联系</p>

                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ url('/contact') }}" method="POST">
                    {{ csrf_field() }}

                    <div class="form-row">
                        <div class="form-group">
                            <label>姓名 <span class="required">*</span></label>
                            <input type="text" name="name" class="form-control{{ $errors->has('name') ? ' error' : '' }}" value="{{ old('name') }}" placeholder="请输入您的姓名">
                            @if($errors->has('name'))
                                <div class="form-error">{{ $errors->first('name') }}</div>
                            @endif
                        </div>
                        <div class="form-group">
                            <label>邮箱</label>
                            <input type="email" name="email" class="form-control{{ $errors->has('email') ? ' error' : '' }}" value="{{ old('email') }}" placeholder="请输入您的邮箱">
                            @if($errors->has('email'))
                                <div class="form-error">{{ $errors->first('email') }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>电话</label>
                            <input type="text" name="phone" class="form-control{{ $errors->has('phone') ? ' error' : '' }}" value="{{ old('phone') }}" placeholder="请输入您的联系电话">
                            @if($errors->has('phone'))
                                <div class="form-error">{{ $errors->first('phone') }}</div>
                            @endif
                        </div>
                        <div class="form-group">
                            <label>主题</label>
                            <input type="text" name="subject" class="form-control{{ $errors->has('subject') ? ' error' : '' }}" value="{{ old('subject') }}" placeholder="请输入留言主题">
                            @if($errors->has('subject'))
                                <div class="form-error">{{ $errors->first('subject') }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="form-group">
                        <label>留言内容 <span class="required">*</span></label>
                        <textarea name="content" class="form-control{{ $errors->has('content') ? ' error' : '' }}" placeholder="请输入您的留言内容">{{ old('content') }}</textarea>
                        @if($errors->has('content'))
                            <div class="form-error">{{ $errors->first('content') }}</div>
                        @endif
                    </div>

                    <button type="submit" class="submit-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                        </svg>
                        提交留言
                    </button>
                </form>
            </div>

            <!-- 地图占位 -->
            <div class="map-placeholder">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                </svg>
                <p>地图加载区域</p>
            </div>
        </div>
    </div>
</div>
@endsection