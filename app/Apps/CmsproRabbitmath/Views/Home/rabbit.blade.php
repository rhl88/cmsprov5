<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <title>小兔口算成长记 - 我的兔子</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.rabbitmath/css/rabbitmath.css?2026072311') }}">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(180deg, #FFF8DC 0%, #FFEFD5 100%);
            font-family: "Microsoft YaHei", sans-serif;
            user-select: none;
            -webkit-user-select: none;
        }
        .top-nav {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 1000;
            background: linear-gradient(135deg, #FF8C00, #FF6347);
            color: #fff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        }
        .nav-title { font-size: 24px; font-weight: bold; }
        .nav-links { display: flex; gap: 18px; align-items: center; }
        .nav-links a {
            color: #fff; text-decoration: none; font-size: 18px;
            padding: 6px 12px; border-radius: 15px; transition: background 0.2s;
        }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .nav-links a.active { background: rgba(255,255,255,0.3); font-weight: bold; }
        .btn-logout {
            background: rgba(255,255,255,0.2); border: none; color: #fff;
            font-size: 18px; padding: 6px 16px; border-radius: 15px; cursor: pointer;
        }
        .btn-logout:hover { background: rgba(255,255,255,0.4); }
        .nav-toggle {
            display: none;
            background: none;
            border: none;
            color: #fff;
            font-size: 22px;
            cursor: pointer;
            padding: 4px 8px;
        }

        .rabbit-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 70px 20px 110px;
            text-align: center;
        }

        /* 签到区 */
        .checkin-section {
            background: #fff;
            border-radius: 20px;
            padding: 18px 20px;
            box-shadow: 0 4px 15px rgba(255,140,0,0.12);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .checkin-info {
            text-align: left;
            flex: 1;
        }
        .checkin-info .ci-title {
            font-size: 17px;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 4px;
        }
        .checkin-info .ci-sub {
            font-size: 13px;
            color: #999;
        }
        .checkin-info .ci-sub .ci-days {
            color: #FF6347;
            font-weight: bold;
        }
        .btn-checkin {
            padding: 12px 24px;
            font-size: 17px;
            font-weight: bold;
            color: #fff;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border: none;
            border-radius: 20px;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(255,165,0,0.3);
            transition: transform 0.2s, opacity 0.2s;
            white-space: nowrap;
        }
        .btn-checkin:hover { transform: translateY(-2px); }
        .btn-checkin:disabled {
            background: #ddd;
            color: #999;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
        .btn-checkin.checked {
            background: #90EE90;
            color: #fff;
        }

        /* 兔子大图 */
        .rabbit-hero {
            background: #fff;
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(255,140,0,0.12);
            margin-bottom: 25px;
            position: relative;
        }
        .rabbit-hero-img {
            width: 220px;
            height: 220px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #FFF8DC;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            transition: transform 0.3s;
            position: relative;
            cursor: pointer;
            touch-action: manipulation;
        }
        .rabbit-hero-img img {
            width: 100%;
            height: auto;
        }
        .rabbit-hero-img video {
            width: 100%;
            height: auto;
            border-radius: 50%;
            object-fit: cover;
        }
        .rabbit-hero-img.bounce {
            animation: bounce 0.5s ease;
        }
        @keyframes bounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .rabbit-hero-img.eat {
            animation: eat 0.8s ease infinite;
        }
        @keyframes eat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        .rabbit-hero-img.sleep {
            animation: sleep 3s ease-in-out infinite;
        }
        @keyframes sleep {
            0%, 100% { transform: scale(1) translateY(0); }
            50% { transform: scale(0.97) translateY(5px); }
        }
        .rabbit-hero-img.happy {
            animation: happy 1s ease;
        }
        @keyframes happy {
            0%, 100% { transform: scale(1) rotate(0deg); }
            15% { transform: scale(1.08) rotate(-8deg); }
            30% { transform: scale(1.08) rotate(8deg); }
            45% { transform: scale(1.06) rotate(-6deg); }
            60% { transform: scale(1.06) rotate(6deg); }
            75% { transform: scale(1.03) rotate(-3deg); }
            90% { transform: scale(1.03) rotate(3deg); }
        }
        .rabbit-hero-img.idle {
            animation: idle 4s ease-in-out infinite;
        }
        @keyframes idle {
            0%, 100% { transform: scale(1) translateY(0); }
            50% { transform: scale(1.02) translateY(-3px); }
        }
        /* 兔子部位热点 */
        .pet-hotzone {
            position: absolute;
            border-radius: 50%;
            cursor: pointer;
            background: transparent;
            z-index: 5;
        }
        .pet-hotzone.head { top: 8%; left: 35%; width: 30%; height: 30%; }
        .pet-hotzone.body { top: 45%; left: 30%; width: 40%; height: 45%; }
        /* 状态指示 */
        .pet-status {
            font-size: 14px;
            color: #999;
            margin-top: 6px;
        }
        .pet-status .status-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 4px;
            vertical-align: middle;
        }
        .pet-status .status-dot.idle { background: #87CEEB; }
        .pet-status .status-dot.eat { background: #3CB371; }
        .pet-status .status-dot.sleep { background: #9370DB; }
        .pet-status .status-dot.happy { background: #FFD700; }
        .pet-status .status-dot.sad { background: #FF6347; }
        .stage-name {
            font-size: 28px;
            font-weight: bold;
            color: #FF8C00;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .stage-name .edit-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(255,140,0,0.12);
            color: #FF8C00;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.2s;
            text-decoration: none;
            border: none;
        }
        .stage-name .edit-btn:hover {
            background: rgba(255,140,0,0.25);
        }
        .stage-subtitle {
            font-size: 15px;
            color: #bbb;
            margin-bottom: 10px;
        }
        .weight-display {
            font-size: 22px;
            color: #8B4513;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        .weight-gain-badge {
            position: absolute;
            top: -8px;
            right: -10px;
            font-size: 14px;
            font-weight: bold;
            color: #3CB371;
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.3s, transform 0.3s;
        }
        .weight-gain-badge.show {
            opacity: 1;
            transform: translateY(-2px);
        }
        /* 阶段进度条 */
        .stage-progress {
            margin-bottom: 10px;
        }
        .stage-progress-label {
            font-size: 16px;
            color: #8B4513;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
        }
        .progress-track {
            height: 16px;
            background: #FFE4B5;
            border-radius: 8px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #FF8C00, #FFD700);
            border-radius: 8px;
            transition: width 0.5s ease;
        }

        /* 状态面板（4状态） */
        .status-panel {
            background: #fff;
            border-radius: 20px;
            padding: 20px 22px;
            box-shadow: 0 4px 15px rgba(255,140,0,0.12);
            margin-bottom: 25px;
        }
        .status-panel-title {
            font-size: 19px;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .status-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .status-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .status-icon {
            font-size: 22px;
            width: 32px;
            text-align: center;
        }
        .status-bar-wrap {
            flex: 1;
            height: 12px;
            background: #FFE4B5;
            border-radius: 6px;
            overflow: hidden;
        }
        .status-bar-fill {
            height: 100%;
            border-radius: 6px;
            transition: width 0.5s ease;
        }
        .status-bar-fill.fill-hunger { background: linear-gradient(90deg, #FF8C00, #FFD700); }
        .status-bar-fill.fill-mood { background: linear-gradient(90deg, #FF69B4, #FFB6C1); }
        .status-bar-fill.fill-cleanliness { background: linear-gradient(90deg, #87CEEB, #B0E0E6); }
        .status-bar-fill.fill-fatigue { background: linear-gradient(90deg, #9370DB, #DDA0DD); }
        .status-value {
            font-size: 13px;
            color: #8B4513;
            min-width: 56px;
            text-align: right;
        }
        .status-alert {
            font-size: 12px;
            color: #FF6347;
            margin-left: 6px;
        }
        .status-actions {
            display: flex;
            justify-content: space-around;
            margin-top: 14px;
            flex-wrap: wrap;
            gap: 8px;
        }
        .btn-interact {
            padding: 8px 14px;
            font-size: 15px;
            font-weight: bold;
            color: #fff;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            transition: transform 0.2s, opacity 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            position: relative;
        }
        .btn-interact:hover { transform: translateY(-2px); }
        .btn-interact:disabled {
            background: #ddd !important;
            color: #999;
            cursor: not-allowed;
            transform: none;
        }
        .btn-interact .cooldown-mask {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.4);
            color: #fff;
            border-radius: 14px;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 13px;
        }
        .btn-interact.cooling .cooldown-mask { display: flex; }
        .btn-pet { background: linear-gradient(135deg, #FFB6C1, #FF69B4); }
        .btn-hug { background: linear-gradient(135deg, #FFA07A, #FF7F50); }
        .btn-bath { background: linear-gradient(135deg, #87CEEB, #4169E1); }
        .btn-kiss { background: linear-gradient(135deg, #FF69B4, #C71585); }
        .btn-lift { background: linear-gradient(135deg, #FFD700, #FF8C00); }
        .btn-stroke { background: linear-gradient(135deg, #98FB98, #3CB371); }

        /* 喂食+碎片合成区 */
        .feed-section {
            background: #fff;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(255,140,0,0.12);
            margin-bottom: 25px;
        }
        .feed-title {
            font-size: 22px;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 20px;
        }
        .feed-items {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        .feed-item {
            text-align: center;
            min-width: 130px;
        }
        .feed-icon {
            font-size: 50px;
            margin-bottom: 8px;
            display: block;
            cursor: grab;
            transition: transform 0.2s;
        }
        .feed-icon:active { cursor: grabbing; transform: scale(1.1); }
        .feed-icon.dragging { opacity: 0.4; }
        .feed-count {
            font-size: 18px;
            color: #8B4513;
            margin-bottom: 4px;
        }
        .feed-fragment {
            font-size: 13px;
            color: #999;
            margin-bottom: 10px;
        }
        .feed-fragment .frag-num { color: #FF6347; font-weight: bold; }
        .btn-feed {
            padding: 10px 30px;
            font-size: 20px;
            font-weight: bold;
            color: #fff;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: transform 0.2s, opacity 0.2s;
        }
        .btn-feed:hover { transform: translateY(-2px); }
        .btn-feed:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .btn-feed-carrot { background: linear-gradient(135deg, #FF8C00, #FF6347); }
        .btn-feed-milk { background: linear-gradient(135deg, #87CEEB, #4169E1); }
        .btn-compose {
            padding: 6px 12px;
            font-size: 13px;
            font-weight: bold;
            color: #fff;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            margin-top: 4px;
            transition: transform 0.2s, opacity 0.2s;
        }
        .btn-compose:hover { transform: translateY(-1px); }
        .btn-compose:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

        /* 底部导航 */
        .bottom-nav {
            text-align: center;
            padding: 20px;
        }
        .bottom-nav a { color: #fff; }
        .btn-back-home {
            display: inline-block;
            padding: 12px 40px;
            font-size: 20px;
            font-weight: bold;
            color: #fff;
            background: linear-gradient(135deg, #90EE90, #3CB371);
            border: none;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.2s;
        }
        .btn-back-home:hover { transform: translateY(-2px); }

        /* 图鉴按钮 */
        .btn-encyclopedia {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border: none;
            color: #fff;
            font-size: 16px;
            padding: 6px 14px;
            border-radius: 15px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(255,165,0,0.3);
            transition: transform 0.2s;
            z-index: 10;
        }
        .btn-encyclopedia:hover { transform: scale(1.05); }

        /* 图鉴弹窗 */
        .encyclopedia-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.6);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        .encyclopedia-overlay.show { display: flex; }
        .encyclopedia-panel {
            background: #FFF8DC;
            border-radius: 20px;
            max-width: 680px;
            width: 92vw;
            max-height: 85vh;
            overflow-y: auto;
            padding: 25px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.3);
        }
        .encyclopedia-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .encyclopedia-title {
            font-size: 26px;
            font-weight: bold;
            color: #FF8C00;
        }
        .encyclopedia-close {
            background: none;
            border: none;
            font-size: 28px;
            color: #999;
            cursor: pointer;
        }
        .encyclopedia-close:hover { color: #333; }
        .encyclopedia-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        .encyclopedia-card {
            background: #fff;
            border-radius: 14px;
            padding: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(255,140,0,0.1);
            position: relative;
            transition: transform 0.2s;
        }
        .encyclopedia-card:hover { transform: translateY(-3px); }
        .encyclopedia-card.locked { opacity: 0.45; filter: grayscale(0.6); }
        .encyclopedia-card.current { border: 3px solid #FF8C00; }
        .encyclopedia-card img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 8px;
        }
        .encyclopedia-card .card-stage { font-size: 13px; color: #999; }
        .encyclopedia-card .card-name { font-size: 15px; font-weight: bold; color: #8B4513; }
        .encyclopedia-card .lock-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            font-size: 14px;
        }

        /* 浮动提示 */
        .floating-tip {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0,0,0,0.75);
            color: #fff;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 16px;
            z-index: 3000;
            opacity: 0;
            transition: opacity 0.3s;
            pointer-events: none;
        }
        .floating-tip.show { opacity: 1; }

        @media (max-width: 768px) {
            .rabbit-container {
                padding: 65px 15px 100px;
            }
            .rabbit-hero { padding: 20px 15px; }
            .rabbit-hero-img { width: 180px; height: 180px; }
            .stage-name { font-size: 22px; }
            .weight-display { font-size: 18px; }
            .feed-section { padding: 18px 15px; }
            .feed-items { gap: 20px; }
            .feed-icon { font-size: 42px; }
            .btn-feed { padding: 8px 22px; font-size: 16px; }
            .btn-back-home { padding: 10px 30px; font-size: 16px; }
            .nav-toggle { display: block; }
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                right: 0;
                background: linear-gradient(135deg, #FF8C00, #FF6347);
                flex-direction: column;
                padding: 12px 20px;
                gap: 10px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.15);
                border-radius: 0 0 12px 12px;
            }
            .nav-links.show { display: flex; }
            .status-actions { gap: 6px; }
            .btn-interact { padding: 6px 10px; font-size: 13px; }
            .checkin-info .ci-title { font-size: 15px; }
            .btn-checkin { padding: 10px 18px; font-size: 15px; }
        }
        @media (max-width: 500px) {
            .encyclopedia-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
<!-- 顶部导航 -->
<div class="top-nav">
    <div class="nav-title">小兔口算成长记</div>
    <button class="nav-toggle" id="navToggle"><i class="fa fa-bars"></i></button>
    <div class="nav-links">
        <a href="{{ rabbitmath_url() }}">闯关</a>
        <a href="{{ rabbitmath_url('rabbit') }}" class="active">兔子</a>
        <a href="{{ rabbitmath_url('review') }}">错题</a>
        <a href="{{ rabbitmath_url('progress') }}">进度</a>
        <a href="{{ rabbitmath_url('collection') }}">收集</a>
        <a href="{{ rabbitmath_url('shop') }}">商城</a>
        <a href="{{ rabbitmath_url('monthly-challenge') }}">挑战</a>
        <button class="btn-logout" id="btnLogout"><i class="fa fa-sign-out"></i> 退出</button>
    </div>
</div>

<div class="rabbit-container">
    <!-- 签到区 -->
    <div class="checkin-section">
        <div class="checkin-info">
            <div class="ci-title">每日签到</div>
            <div class="ci-sub">
                已连续签到 <span class="ci-days" id="checkinDays">{{ $rabbitInfo['consecutive_check_days'] ?? 0 }}</span> 天
                @if (!empty($rabbitInfo['is_checked_today']))
                    <span style="color:#3CB371;">· 今日已签到</span>
                @endif
            </div>
        </div>
        <button class="btn-checkin @if (!empty($rabbitInfo['is_checked_today'])) checked @endif"
                id="btnCheckin" @if (!empty($rabbitInfo['is_checked_today'])) disabled @endif>
            @if (!empty($rabbitInfo['is_checked_today']))
                <i class="fa fa-check"></i> 已签到
            @else
                <i class="fa fa-gift"></i> 签到领奖励
            @endif
        </button>
    </div>

    <!-- 兔子大图展示 -->
    <div class="rabbit-hero">
        <button class="btn-encyclopedia" id="btnEncyclopedia"><i class="fa fa-book"></i> 图鉴</button>
        <div class="rabbit-hero-img" id="rabbitImg">
            <img src="{{ asset($rabbitInfo['image_url']) }}" alt="我的小兔" id="rabbitImage" onerror="this.onerror=null;this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🐰</text></svg>'">
            <video id="rabbitVideo" style="display:none;" muted loop playsinline></video>
            <!-- 兔子部位热点 -->
            <div class="pet-hotzone head" id="hotzoneHead" title="摸摸头"></div>
            <div class="pet-hotzone body" id="hotzoneBody" title="抱一抱"></div>
        </div>
        <div class="stage-name">
            <span id="rabbitNameDisplay">{{ $gameUser->rabbit_name ?? $rabbitInfo['stage_name'] }}</span>
            <button class="edit-btn" id="btnEditRabbitName" title="给兔子取名"><i class="fa fa-pencil"></i></button>
        </div>
        <div class="stage-subtitle" id="rabbitSubtitle">{{ $rabbitInfo['stage_name'] }}</div>
        <div class="pet-status" id="petStatus"><span class="status-dot idle"></span>开心等你</div>
        <div class="weight-display" id="weightDisplay">体重 {{ $rabbitInfo['weight'] }}g <span class="weight-gain-badge" id="weightGainBadge"></span></div>
        <!-- 阶段进度条 -->
        <div class="stage-progress">
            <div class="stage-progress-label">
                <span>阶段进度</span>
                <span id="progressPct">{{ $rabbitInfo['stage_progress'] }}%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="progressFill" style="width: {{ min(100, $rabbitInfo['stage_progress']) }}%"></div>
            </div>
        </div>
        <!-- 今日喂食目标 -->
        <div class="stage-progress">
            <div class="stage-progress-label">
                <span>今日喂食目标</span>
                <span id="feedingTargetText">{{ $rabbitInfo['today_feeds_done'] }}/{{ $rabbitInfo['daily_feeding_target'] }} 次</span>
            </div>
            <div class="progress-track">
                @php
                    $feedPct = $rabbitInfo['daily_feeding_target'] > 0
                        ? min(round($rabbitInfo['today_feeds_done'] / $rabbitInfo['daily_feeding_target'] * 100, 1), 100)
                        : 0;
                @endphp
                <div class="progress-fill" id="feedingTargetFill" style="width: {{ $feedPct }}%; background: linear-gradient(90deg, #FFB6C1, #FF69B4);"></div>
            </div>
            <div class="progress-tip" id="feedingTargetTip" style="font-size:13px;color:#999;margin-top:4px;">
                @if ($rabbitInfo['target_achieved'])
                    <span style="color:#FF69B4;font-weight:bold;">🎯 目标已达成！碎片翻倍 ×{{ $rabbitInfo['fragment_multiplier'] }} 中</span>
                @else
                    再喂 {{ max(0, $rabbitInfo['daily_feeding_target'] - $rabbitInfo['today_feeds_done']) }} 次达成目标，碎片翻倍奖励
                @endif
            </div>
        </div>
        <!-- 今日标准轮次（参考值） -->
        <div class="stage-progress">
            <div class="stage-progress-label">
                <span>今日标准轮次</span>
                <span id="standardRoundsText">{{ $rabbitInfo['today_rounds_passed'] }}/{{ $rabbitInfo['standard_rounds'] }} 轮</span>
            </div>
            <div class="progress-track">
                @php
                    $roundsPct = $rabbitInfo['standard_rounds'] > 0
                        ? min(round($rabbitInfo['today_rounds_passed'] / $rabbitInfo['standard_rounds'] * 100, 1), 100)
                        : 0;
                @endphp
                <div class="progress-fill" id="standardRoundsFill" style="width: {{ $roundsPct }}%; background: linear-gradient(90deg, #98FB98, #32CD32);"></div>
            </div>
            <div class="progress-tip" style="font-size:12px;color:#999;margin-top:4px;">
                每轮全对得1碎片，{{ $rabbitInfo['standard_rounds'] }}轮可得{{ $rabbitInfo['daily_feeding_target'] }}份食物
            </div>
        </div>
    </div>

    <!-- 状态面板（4状态） -->
    <div class="status-panel">
        <div class="status-panel-title">
            <i class="fa fa-heartbeat" style="color:#FF69B4;"></i> 宠物状态
        </div>
        <div class="status-list">
            <div class="status-item">
                <span class="status-icon">🍗</span>
                <div class="status-bar-wrap">
                    <div class="status-bar-fill fill-hunger" id="hungerBar" style="width: {{ $rabbitInfo['hunger'] ?? 100 }}%;"></div>
                </div>
                <span class="status-value" id="hungerText">{{ $rabbitInfo['hunger'] ?? 100 }}/100</span>
                @if (($rabbitInfo['hunger'] ?? 100) < 30)<span class="status-alert">饿坏了</span>@endif
            </div>
            <div class="status-item">
                <span class="status-icon">😊</span>
                <div class="status-bar-wrap">
                    <div class="status-bar-fill fill-mood" id="moodBar" style="width: {{ $rabbitInfo['mood'] ?? 100 }}%;"></div>
                </div>
                <span class="status-value" id="moodText">{{ $rabbitInfo['mood'] ?? 100 }}/100</span>
                @if (($rabbitInfo['mood'] ?? 100) < ($rabbitInfo['mood_sad_threshold'] ?? 30))<span class="status-alert">心情差</span>@endif
            </div>
            <div class="status-item">
                <span class="status-icon">🛁</span>
                <div class="status-bar-wrap">
                    <div class="status-bar-fill fill-cleanliness" id="cleanlinessBar" style="width: {{ $rabbitInfo['cleanliness'] ?? 100 }}%;"></div>
                </div>
                <span class="status-value" id="cleanlinessText">{{ $rabbitInfo['cleanliness'] ?? 100 }}/100</span>
                @if (($rabbitInfo['cleanliness'] ?? 100) < ($rabbitInfo['cleanliness_dirty_threshold'] ?? 30))<span class="status-alert">该洗澡了</span>@endif
            </div>
            <div class="status-item">
                <span class="status-icon">😴</span>
                <div class="status-bar-wrap">
                    <div class="status-bar-fill fill-fatigue" id="fatigueBar" style="width: {{ $rabbitInfo['fatigue'] ?? 0 }}%;"></div>
                </div>
                <span class="status-value" id="fatigueText">{{ $rabbitInfo['fatigue'] ?? 0 }}/100</span>
                @if (($rabbitInfo['fatigue'] ?? 0) >= ($rabbitInfo['fatigue_block_threshold'] ?? 100))<span class="status-alert">太累了</span>@endif
            </div>
        </div>
        <div class="status-actions">
            <button class="btn-interact btn-pet" id="btnPet" data-cooldown="5">
                👆 摸头 <span class="cooldown-mask"></span>
            </button>
            <button class="btn-interact btn-hug" id="btnHug" data-cooldown="10">
                🤗 抱抱 <span class="cooldown-mask"></span>
            </button>
            <button class="btn-interact btn-bath" id="btnBath" data-cooldown="30">
                🛁 洗澡 <span class="cooldown-mask"></span>
            </button>
            <button class="btn-interact btn-kiss" id="btnKiss" data-cooldown="15">
                💋 亲亲 <span class="cooldown-mask"></span>
            </button>
            <button class="btn-interact btn-lift" id="btnLift" data-cooldown="60">
                ✋ 举高高 <span class="cooldown-mask"></span>
            </button>
            <button class="btn-interact btn-stroke" id="btnStroke" data-cooldown="0">
                🤚 抚摸 <span class="cooldown-mask"></span>
            </button>
        </div>
    </div>

    <!-- 喂食区（含碎片合成） -->
    <div class="feed-section">
        <div class="feed-title">喂食小兔</div>
        <div class="feed-items">
            <div class="feed-item">
                <span class="feed-icon" id="feedIconCarrot" draggable="true">🥕</span>
                <div class="feed-count">胡萝卜 x<span id="carrotCount">{{ $rabbitInfo['food_carrot'] }}</span></div>
                <div class="feed-fragment">
                    碎片 <span class="frag-num" id="carrotFragCount">{{ $rabbitInfo['food_carrot_fragments'] ?? 0 }}</span>/{{ $rabbitInfo['fragments_per_food'] ?? 5 }}
                    <button class="btn-compose" id="btnComposeCarrot"
                        @if (($rabbitInfo['food_carrot_fragments'] ?? 0) < ($rabbitInfo['fragments_per_food'] ?? 5)) disabled @endif>
                        合成
                    </button>
                </div>
                <button class="btn-feed btn-feed-carrot" id="btnFeedCarrot" {{ $rabbitInfo['food_carrot'] <= 0 ? 'disabled' : '' }}>喂食</button>
            </div>
            <div class="feed-item">
                <span class="feed-icon" id="feedIconMilk" draggable="true">🥛</span>
                <div class="feed-count">牛奶 x<span id="milkCount">{{ $rabbitInfo['food_milk'] }}</span></div>
                <div class="feed-fragment">
                    碎片 <span class="frag-num" id="milkFragCount">{{ $rabbitInfo['food_milk_fragments'] ?? 0 }}</span>/{{ $rabbitInfo['fragments_per_food'] ?? 5 }}
                    <button class="btn-compose" id="btnComposeMilk"
                        @if (($rabbitInfo['food_milk_fragments'] ?? 0) < ($rabbitInfo['fragments_per_food'] ?? 5)) disabled @endif
                        合成
                    </button>
                </div>
                <button class="btn-feed btn-feed-milk" id="btnFeedMilk" {{ $rabbitInfo['food_milk'] <= 0 ? 'disabled' : '' }}>喂食</button>
            </div>
        </div>
        <div style="margin-top:12px;font-size:13px;color:#999;">
            <i class="fa fa-info-circle"></i> 闯关全对一轮可获得1个碎片，{{ $rabbitInfo['fragments_per_food'] ?? 5 }}个碎片可合成1份食物
        </div>
    </div>

    <!-- 底部导航 -->
    <div class="bottom-nav">
        <a href="{{ rabbitmath_url() }}" class="btn-back-home"><i class="fa fa-home"></i> 返回主界面</a>
    </div>
</div>

<!-- 浮动提示 -->
<div class="floating-tip" id="floatingTip"></div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery;
    var layer = layui.layer;

    // 配置数据
    var rabbitInfo = @json($rabbitInfo);
    var fragmentsPerFood = {{ $rabbitInfo['fragments_per_food'] ?? 5 }};
    var moodSadThreshold = {{ $rabbitInfo['mood_sad_threshold'] ?? 30 }};
    var cleanDirtyThreshold = {{ $rabbitInfo['cleanliness_dirty_threshold'] ?? 30 }};
    var fatigueBlockThreshold = {{ $rabbitInfo['fatigue_block_threshold'] ?? 100 }};

    // 导航栏切换（移动端汉堡菜单）
    $('#navToggle').on('click', function(){
        $('.nav-links').toggleClass('show');
    });

    // CSRF & 401统一处理
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function() {
                layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                    window.location.href = '{{ rabbitmath_url("login") }}';
                });
            }
        }
    });

    // 浮动提示
    var floatingTimer = null;
    function showTip(msg, duration) {
        duration = duration || 1500;
        var $tip = $('#floatingTip');
        $tip.text(msg).addClass('show');
        clearTimeout(floatingTimer);
        floatingTimer = setTimeout(function(){
            $tip.removeClass('show');
        }, duration);
    }

    // 兔子命名
    $('#btnEditRabbitName').on('click', function(){
        var currentName = $('#rabbitNameDisplay').text();
        if (currentName === '{{ $rabbitInfo['stage_name'] }}') currentName = '';
        layer.prompt({
            title: '给兔子取个名字吧',
            value: currentName,
            maxlength: 30,
            formType: 0,
            area: ['320px', '180px']
        }, function(val, index){
            val = $.trim(val);
            if (!val) {
                layer.msg('名字不能为空', {icon: 0, time: 1000});
                return;
            }
            $.post('{{ rabbitmath_api_url("rabbit/name") }}', {name: val}, function(res){
                if (res.code === 0) {
                    $('#rabbitNameDisplay').text(res.data.rabbit_name);
                    layer.msg('名字已更新', {icon: 1, time: 1000});
                } else {
                    layer.msg(res.message || '保存失败', {icon: 2});
                }
            });
            layer.close(index);
        });
    });

    // 宠物状态动画管理
    var currentAnimState = 'idle';
    var idleTimer = null;
    var animConfig = @json($animationsConfig ?? []);
    var petStage = {{ isset($currentStage) ? $currentStage : ($rabbitInfo['stage'] ?? 1) }};

    function getAnimUrl(state) {
        var stageAnims = animConfig[petStage] || {};
        var item = stageAnims[state];
        if (item && item.url) return item.url;
        var stage1Anims = animConfig[1] || {};
        var fallback = stage1Anims[state];
        return (fallback && fallback.url) ? fallback.url : '';
    }

    function setPetState(state) {
        var imgEl = $('#rabbitImg');
        var statusEl = $('#petStatus');
        var videoEl = $('#rabbitVideo');
        var imageEl = $('#rabbitImage');

        imgEl.removeClass('bounce eat sleep happy idle');
        currentAnimState = state;
        imgEl.addClass(state);

        var stateLabels = {
            idle: '<span class="status-dot idle"></span>开心等你',
            eat: '<span class="status-dot eat"></span>吃得好香',
            sleep: '<span class="status-dot sleep"></span>打盹中',
            happy: '<span class="status-dot happy"></span>超开心'
        };
        // 心情低时显示sad状态
        if (state === 'idle' && rabbitInfo.mood < moodSadThreshold) {
            stateLabels.idle = '<span class="status-dot sad"></span>心情不好';
        }
        statusEl.html(stateLabels[state] || stateLabels.idle);

        var animUrl = getAnimUrl(state);
        if (animUrl) {
            var isVideo = /\.(mp4|webm)$/i.test(animUrl);
            if (isVideo) {
                imageEl.hide();
                videoEl.attr('src', animUrl).show()[0].play().catch(function(){});
            } else {
                videoEl.hide();
                imageEl.attr('src', animUrl).show();
            }
        } else {
            videoEl.hide();
            imageEl.attr('src', '{{ asset($rabbitInfo["image_url"]) }}').show();
        }

        if (state === 'eat' || state === 'happy' || state === 'bounce') {
            var duration = state === 'bounce' ? 500 : (state === 'eat' ? 10000 : 1000);
            setTimeout(function(){ setPetState('idle'); }, duration);
        }

        clearTimeout(idleTimer);
        idleTimer = setTimeout(function(){
            if (currentAnimState === 'idle') {
                setPetState('sleep');
            }
        }, 30000);
    }

    setPetState('idle');

    // 更新今日喂食目标进度显示
    function updateFeedingTargetProgress(feedsDone, target, achieved, multiplier) {
        var pct = target > 0 ? Math.min(Math.round(feedsDone / target * 100), 100) : 0;
        $('#feedingTargetText').text(feedsDone + '/' + target + ' 次');
        $('#feedingTargetFill').css('width', pct + '%');
        if (achieved) {
            $('#feedingTargetTip').html('<span style="color:#FF69B4;font-weight:bold;">🎯 目标已达成！碎片翻倍 ×' + multiplier + ' 中</span>');
        } else {
            var remain = Math.max(0, target - feedsDone);
            $('#feedingTargetTip').text('再喂 ' + remain + ' 次达成目标，碎片翻倍奖励');
        }
    }

    // 更新状态面板
    function updateStatusPanel(data) {
        if (data.hunger !== undefined) {
            rabbitInfo.hunger = data.hunger;
            $('#hungerBar').css('width', Math.min(100, data.hunger) + '%');
            $('#hungerText').text(data.hunger + '/100');
        }
        if (data.mood !== undefined) {
            rabbitInfo.mood = data.mood;
            $('#moodBar').css('width', Math.min(100, data.mood) + '%');
            $('#moodText').text(data.mood + '/100');
        }
        if (data.cleanliness !== undefined) {
            rabbitInfo.cleanliness = data.cleanliness;
            $('#cleanlinessBar').css('width', Math.min(100, data.cleanliness) + '%');
            $('#cleanlinessText').text(data.cleanliness + '/100');
        }
        if (data.fatigue !== undefined) {
            rabbitInfo.fatigue = data.fatigue;
            $('#fatigueBar').css('width', Math.min(100, data.fatigue) + '%');
            $('#fatigueText').text(data.fatigue + '/100');
        }
    }

    // 更新食物与碎片显示
    function updateFoodDisplay(data) {
        if (data.food_carrot !== undefined) {
            $('#carrotCount').text(data.food_carrot);
            $('#btnFeedCarrot').prop('disabled', data.food_carrot <= 0);
        }
        if (data.food_milk !== undefined) {
            $('#milkCount').text(data.food_milk);
            $('#btnFeedMilk').prop('disabled', data.food_milk <= 0);
        }
        if (data.food_carrot_fragments !== undefined) {
            $('#carrotFragCount').text(data.food_carrot_fragments);
            $('#btnComposeCarrot').prop('disabled', data.food_carrot_fragments < fragmentsPerFood);
        }
        if (data.food_milk_fragments !== undefined) {
            $('#milkFragCount').text(data.food_milk_fragments);
            $('#btnComposeMilk').prop('disabled', data.food_milk_fragments < fragmentsPerFood);
        }
    }

    // 展现可爱喂食提示弹窗（适用于每日答题未达标时）
    function showFeedLimitDialog(remain) {
        var tips = [
            '小主人，今天再答 ' + remain + ' 道题，小兔就能吃上大餐啦～',
            '再答 ' + remain + ' 道题，小兔的肚子就咕咕叫等你喂啦～',
            '小主人加油哦！再答 ' + remain + ' 道题就能喂小兔了～',
        ];
        var msg = tips[Math.floor(Math.random() * tips.length)];
        layer.open({
            type: 0,
            title: '🐰 小兔在等你',
            content: '<div style="padding:20px 10px;text-align:center;font-size:18px;color:#8B4513;line-height:1.8;">' + msg + '<br><span style="font-size:14px;color:#bbb;">先去闯关答够题再来吧～</span></div>',
            area: ['380px', 'auto'],
            btn: ['好，马上去闯关！', '再等会儿'],
            yes: function(index) {
                window.location.href = '{{ rabbitmath_url('game') }}';
                layer.close(index);
            }
        });
    }

    // 喂食
    function feedRabbit(foodType) {
        $.post('{{ rabbitmath_api_url("rabbit/feed") }}', {food_type: foodType}, function(res) {
            if (res.code === 0) {
                var data = res.data;
                $('#weightDisplay').html('体重 ' + data.current_weight + 'g <span class="weight-gain-badge show" id="weightGainBadge">+' + data.weight_gain + 'g</span>');
                setTimeout(function(){
                    $('#weightGainBadge').removeClass('show');
                }, 2500);

                updateFoodDisplay(data);
                updateStatusPanel(data);
                setPetState('eat');

                $('#progressPct').text(data.stage_progress + '%');
                $('#progressFill').css('width', Math.min(100, data.stage_progress) + '%');

                if (data.today_feeds_done !== undefined) {
                    updateFeedingTargetProgress(
                        data.today_feeds_done,
                        data.daily_feeding_target,
                        data.target_achieved,
                        data.fragment_multiplier
                    );
                }

                if (data.stage_completed) {
                    var msg = data.stage_completed.message;
                    layer.alert(msg, {
                        icon: 1,
                        title: '兔子成长了！',
                        btn: ['太好了！']
                    }, function() {
                        window.location.reload();
                    });
                }
            } else {
                if (res.data && res.data.error_code === 'feed_daily_limit') {
                    showFeedLimitDialog(res.data.remain);
                } else {
                    layer.msg(res.message || '喂食失败', {icon: 2});
                }
            }
        }).fail(function() {
            layer.msg('网络错误', {icon: 2});
        });
    }

    $('#btnFeedCarrot').on('click', function(){ feedRabbit('carrot'); });
    $('#btnFeedMilk').on('click', function(){ feedRabbit('milk'); });

    // 签到
    $('#btnCheckin').on('click', function(){
        var $btn = $(this);
        if ($btn.prop('disabled')) return;
        $.post('{{ rabbitmath_api_url("rabbit/checkin") }}', {}, function(res){
            if (res.code === 0) {
                var data = res.data;
                // 更新签到按钮状态
                $btn.addClass('checked').prop('disabled', true).html('<i class="fa fa-check"></i> 已签到');
                $('#checkinDays').text(data.consecutive_check_days);

                // 更新食物/碎片显示
                updateFoodDisplay(data);

                // 基础奖励提示
                var msg = '';
                if (data.is_food_reward) {
                    var ft = data.base_reward_type;
                    msg = '签到成功！获得1份' + (ft === 'carrot' ? '胡萝卜🥕' : '牛奶🥛') + '！';
                } else {
                    var ft = data.base_reward_type;
                    if (ft === 'carrot') msg = '签到成功！获得1个胡萝卜碎片🥕';
                    else if (ft === 'milk') msg = '签到成功！获得1个牛奶碎片🥛';
                    else msg = '签到成功！';
                }

                // 里程碑奖励
                if (data.milestone) {
                    msg += '\n🎉 ' + data.milestone.message;
                    setPetState('happy');
                    layer.alert(msg.replace(/\n/g, '<br>'), {
                        icon: 6, title: '签到奖励', btn: ['太棒啦！']
                    });
                } else {
                    showTip(msg, 2000);
                    setPetState('happy');
                    setTimeout(function(){ setPetState('idle'); }, 1200);
                }
            } else {
                layer.msg(res.message || '签到失败', {icon: 2});
            }
        }).fail(function(){
            layer.msg('网络错误', {icon: 2});
        });
    });

    // 碎片合成
    function composeFood(foodType) {
        $.post('{{ rabbitmath_api_url("rabbit/compose") }}', {food_type: foodType}, function(res){
            if (res.code === 0) {
                var data = res.data;
                updateFoodDisplay(data);
                showTip(data.message || '合成成功！', 1800);
                setPetState('happy');
                setTimeout(function(){ setPetState('idle'); }, 1000);
            } else {
                layer.msg(res.message || '合成失败', {icon: 2});
            }
        }).fail(function(){
            layer.msg('网络错误', {icon: 2});
        });
    }

    $('#btnComposeCarrot').on('click', function(){ composeFood('carrot'); });
    $('#btnComposeMilk').on('click', function(){ composeFood('milk'); });

    // 互动按钮冷却管理
    var cooldownTimers = {};
    function startCooldown(btnId, seconds) {
        if (seconds <= 0) return;
        var $btn = $('#' + btnId);
        $btn.addClass('cooling');
        var remain = seconds;
        $btn.find('.cooldown-mask').text(remain + 's');
        clearInterval(cooldownTimers[btnId]);
        cooldownTimers[btnId] = setInterval(function(){
            remain--;
            if (remain <= 0) {
                clearInterval(cooldownTimers[btnId]);
                $btn.removeClass('cooling');
            } else {
                $btn.find('.cooldown-mask').text(remain + 's');
            }
        }, 1000);
    }

    // 通用互动调用
    function interact(action, btnId) {
        var $btn = $('#' + btnId);
        if ($btn.prop('disabled') || $btn.hasClass('cooling')) return;
        $.post('{{ rabbitmath_api_url("rabbit/") }}' + action, {}, function(res){
            if (res.code === 0) {
                var data = res.data;
                updateStatusPanel(data);
                showTip(data.message, 1500);
                // 触发动画
                if (action === 'bath') {
                    setPetState('happy');
                } else if (action === 'lift') {
                    setPetState('bounce');
                } else {
                    setPetState('happy');
                }
                setTimeout(function(){ setPetState('idle'); }, 1200);
                // 启动冷却
                if (data.cooldown && data.cooldown > 0) {
                    startCooldown(btnId, data.cooldown);
                }
            } else {
                layer.msg(res.message || '互动失败', {icon: 2});
            }
        }).fail(function(){
            layer.msg('网络错误', {icon: 2});
        });
    }

    $('#btnPet').on('click', function(){ interact('pet', 'btnPet'); });
    $('#btnHug').on('click', function(){ interact('hug', 'btnHug'); });
    $('#btnBath').on('click', function(){ interact('bath', 'btnBath'); });
    $('#btnKiss').on('click', function(){ interact('kiss', 'btnKiss'); });
    $('#btnLift').on('click', function(){ interact('lift', 'btnLift'); });
    $('#btnStroke').on('click', function(){ interact('stroke', 'btnStroke'); });

    // 兔子部位热点：单击头部=摸头，双击头部=亲吻，单击身体=抱抱，长按=抚摸
    var headClickCount = 0;
    var headClickTimer = null;
    $('#hotzoneHead').on('click', function(e){
        e.stopPropagation();
        headClickCount++;
        if (headClickCount === 1) {
            headClickTimer = setTimeout(function(){
                // 单击 → 摸头
                interact('pet', 'btnPet');
                headClickCount = 0;
            }, 280);
        } else if (headClickCount === 2) {
            clearTimeout(headClickTimer);
            // 双击 → 亲吻
            interact('kiss', 'btnKiss');
            headClickCount = 0;
        }
    });

    $('#hotzoneBody').on('click', function(e){
        e.stopPropagation();
        // 单击身体 → 抱抱
        interact('hug', 'btnHug');
    });

    // 长按任意位置 → 抚摸
    var longPressTimer = null;
    var longPressTarget = null;
    $('#rabbitImg').on('touchstart mousedown', function(e){
        longPressTarget = e.currentTarget;
        longPressTimer = setTimeout(function(){
            interact('stroke', 'btnStroke');
            longPressTimer = null;
        }, 600);
    }).on('touchend touchcancel mouseup mouseleave', function(){
        if (longPressTimer) {
            clearTimeout(longPressTimer);
            longPressTimer = null;
        }
    });

    // 拖拽喂食（HTML5 drag & drop + touch fallback）
    function setupDragFeed(iconId, foodType) {
        var $icon = $('#' + iconId);
        // HTML5 桌面端
        $icon.on('dragstart', function(e){
            e.originalEvent.dataTransfer.setData('text/plain', foodType);
            $icon.addClass('dragging');
        }).on('dragend', function(){
            $icon.removeClass('dragging');
        });
        $('#rabbitImg').on('dragover', function(e){
            e.preventDefault();
        }).on('drop', function(e){
            e.preventDefault();
            var ft = e.originalEvent.dataTransfer.getData('text/plain');
            if (ft === foodType) {
                feedRabbit(foodType);
            }
        });
    }
    setupDragFeed('feedIconCarrot', 'carrot');
    setupDragFeed('feedIconMilk', 'milk');

    // 退出登录
    $('#btnLogout').on('click', function(){
        layer.confirm('确定要退出登录吗？', {icon: 3, title: '提示'}, function(index){
            $.post('{{ rabbitmath_api_url("auth/logout") }}', {}, function(res) {
                if (res.code === 0) {
                    window.location.href = '{{ rabbitmath_url("login") }}';
                }
            });
            layer.close(index);
        });
    });

    // 图鉴弹窗
    var stageNames = @json(\App\Apps\CmsproRabbitmath\Models\GameUser::$stageNames);
    var currentStage = {{ $gameUser->current_stage }};
    var baseUrl = '{{ asset("apps/cmspro.rabbitmath/rabbit") }}';
    var fallbackImg = 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🐰</text></svg>';

    var gridHtml = '';
    for (var i = 1; i <= 18; i++) {
        var isLocked = i > currentStage;
        var isCurrent = i === currentStage;
        var cls = 'encyclopedia-card';
        if (isLocked) cls += ' locked';
        if (isCurrent) cls += ' current';
        gridHtml += '<div class="' + cls + '">';
        if (isLocked) gridHtml += '<span class="lock-badge">🔒</span>';
        gridHtml += '<img src="' + baseUrl + '/stage' + i + '.png" alt="阶段' + i + '" onerror="this.onerror=null;this.src=\'' + fallbackImg + '\'">';
        gridHtml += '<div class="card-stage">阶段 ' + i + '</div>';
        gridHtml += '<div class="card-name">' + (isLocked ? '???' : stageNames[i]) + '</div>';
        gridHtml += '</div>';
    }
    $('#encyclopediaGrid').html(gridHtml);

    $('#btnEncyclopedia').on('click', function(){
        $('#encyclopediaOverlay').addClass('show');
    });
    $('#encyclopediaClose').on('click', function(){
        $('#encyclopediaOverlay').removeClass('show');
    });
    $('#encyclopediaOverlay').on('click', function(e){
        if (e.target === this) {
            $(this).removeClass('show');
        }
    });
});
</script>

<!-- 图鉴弹窗 -->
<div class="encyclopedia-overlay" id="encyclopediaOverlay">
    <div class="encyclopedia-panel">
        <div class="encyclopedia-header">
            <div class="encyclopedia-title">兔子形象图鉴</div>
            <button class="encyclopedia-close" id="encyclopediaClose">&times;</button>
        </div>
        <div class="encyclopedia-grid" id="encyclopediaGrid"></div>
    </div>
</div>
</body>
</html>
