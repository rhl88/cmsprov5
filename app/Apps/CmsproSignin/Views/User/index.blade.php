<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>每日签到</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .signin-page { max-width: 800px; margin: 0 auto; padding: 20px; }

        /* 签到状态卡片 */
        .status-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            padding: 30px;
            color: #fff;
            text-align: center;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }
        .status-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
        }
        .status-card .continuous-label { font-size: 14px; opacity: 0.85; margin-bottom: 8px; }
        .status-card .continuous-days { font-size: 56px; font-weight: bold; line-height: 1.1; }
        .status-card .continuous-days span { font-size: 18px; font-weight: normal; margin-left: 4px; }
        .status-card .signin-btn-wrap { margin-top: 20px; }
        .status-card .btn-signin {
            display: inline-block;
            padding: 12px 48px;
            font-size: 16px;
            font-weight: bold;
            color: #764ba2;
            background: #fff;
            border: none;
            border-radius: 24px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }
        .status-card .btn-signin:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.2); }
        .status-card .btn-signin.disabled {
            background: rgba(255,255,255,0.4);
            color: rgba(255,255,255,0.8);
            cursor: not-allowed;
            box-shadow: none;
        }
        .status-card .btn-signin.disabled:hover { transform: none; }

        /* 日历区域 */
        .calendar-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .calendar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .calendar-header .month-title { font-size: 18px; font-weight: bold; color: #333; }
        .calendar-header .month-nav {
            display: flex;
            gap: 8px;
        }
        .calendar-header .month-nav button {
            width: 32px;
            height: 32px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
            font-size: 14px;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .calendar-header .month-nav button:hover { border-color: #667eea; color: #667eea; }
        .calendar-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
            margin-bottom: 8px;
        }
        .calendar-weekdays span {
            font-size: 13px;
            color: #999;
            padding: 6px 0;
        }
        .calendar-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 4px;
        }
        .calendar-day {
            text-align: center;
            padding: 8px 0;
            border-radius: 8px;
            font-size: 14px;
            color: #333;
            position: relative;
        }
        .calendar-day.other-month { color: #ccc; }
        .calendar-day.today { font-weight: bold; color: #667eea; }
        .calendar-day.signed {
            background: #e8f5e9;
            color: #16b777;
            font-weight: bold;
        }
        .calendar-day.signed::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 50%;
            transform: translateX(-50%);
            width: 6px;
            height: 6px;
            background: #16b777;
            border-radius: 50%;
        }
        .calendar-day.today.signed {
            background: #667eea;
            color: #fff;
        }
        .calendar-day.today.signed::after { background: #fff; }

        /* 奖励说明 */
        .reward-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }
        .reward-card .reward-title { font-size: 16px; font-weight: bold; color: #333; margin-bottom: 16px; }
        .reward-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }
        .reward-item {
            text-align: center;
            padding: 12px 4px;
            border-radius: 8px;
            background: #f8f9fa;
            border: 1px solid #eee;
            transition: all 0.2s;
        }
        .reward-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: transparent;
            color: #fff;
        }
        .reward-item .reward-day { font-size: 12px; color: #999; margin-bottom: 4px; }
        .reward-item.active .reward-day { color: rgba(255,255,255,0.8); }
        .reward-item .reward-points { font-size: 16px; font-weight: bold; color: #333; }
        .reward-item.active .reward-points { color: #fff; }

        /* 宝箱动画 */
        .treasure-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 99999;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }
        .treasure-overlay.show { display: flex; }
        .treasure-scene {
            text-align: center;
            position: relative;
            z-index: 2;
        }
        .treasure-chest {
            width: 140px; height: 140px;
            margin: 0 auto;
            position: relative;
            animation: chestBounce 0.6s ease-out;
        }
        .treasure-chest .chest-body {
            width: 140px; height: 90px;
            background: linear-gradient(180deg, #c8962e 0%, #a67420 40%, #8b5e14 100%);
            border-radius: 12px 12px 8px 8px;
            position: absolute; bottom: 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.4), inset 0 2px 4px rgba(255,255,255,0.3);
        }
        .treasure-chest .chest-body::before {
            content: '';
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 30px; height: 30px;
            background: linear-gradient(135deg, #ffd700, #ffaa00);
            border-radius: 50%;
            border: 3px solid #b8860b;
            box-shadow: 0 0 15px rgba(255,215,0,0.6);
        }
        .treasure-chest .chest-lid {
            width: 150px; height: 50px;
            background: linear-gradient(180deg, #daa520 0%, #c8962e 100%);
            border-radius: 20px 20px 0 0;
            position: absolute; top: 0;
            left: -5px;
            transform-origin: bottom center;
            animation: lidOpen 0.8s 0.3s ease-out forwards;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.2), inset 0 2px 4px rgba(255,255,255,0.3);
        }
        .treasure-chest .chest-lid::after {
            content: '';
            position: absolute;
            bottom: 0; left: 50%;
            transform: translateX(-50%);
            width: 40px; height: 8px;
            background: #8b5e14;
            border-radius: 0 0 4px 4px;
        }
        .treasure-chest.chest-copper .chest-body { background: linear-gradient(180deg, #cd7f32 0%, #a0522d 100%); }
        .treasure-chest.chest-copper .chest-lid { background: linear-gradient(180deg, #cd7f32 0%, #b87333 100%); }
        .treasure-chest.chest-silver .chest-body { background: linear-gradient(180deg, #c0c0c0 0%, #a8a8a8 100%); }
        .treasure-chest.chest-silver .chest-lid { background: linear-gradient(180deg, #d4d4d4 0%, #c0c0c0 100%); }
        .treasure-chest.chest-gold .chest-body { background: linear-gradient(180deg, #ffd700 0%, #daa520 100%); }
        .treasure-chest.chest-gold .chest-lid { background: linear-gradient(180deg, #ffe44d 0%, #ffd700 100%); }
        .treasure-chest.chest-diamond .chest-body { background: linear-gradient(180deg, #b9f2ff 0%, #7dd3e8 100%); }
        .treasure-chest.chest-diamond .chest-lid { background: linear-gradient(180deg, #d4f5ff 0%, #b9f2ff 100%); }
        .treasure-chest.chest-diamond .chest-body::before {
            background: linear-gradient(135deg, #e0f7ff, #7dd3e8);
            border-color: #5bb8d0;
        }
        .treasure-glow {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 200px; height: 200px;
            border-radius: 50%;
            opacity: 0;
            animation: glowPulse 1.2s 0.5s ease-out forwards;
        }
        .treasure-glow.glow-copper { background: radial-gradient(circle, rgba(205,127,50,0.4) 0%, transparent 70%); }
        .treasure-glow.glow-silver { background: radial-gradient(circle, rgba(192,192,192,0.4) 0%, transparent 70%); }
        .treasure-glow.glow-gold { background: radial-gradient(circle, rgba(255,215,0,0.5) 0%, transparent 70%); }
        .treasure-glow.glow-diamond { background: radial-gradient(circle, rgba(125,211,232,0.5) 0%, transparent 70%); }
        .treasure-result {
            margin-top: 24px;
            opacity: 0;
            animation: resultFadeIn 0.5s 1s ease-out forwards;
        }
        .treasure-result .treasure-name {
            font-size: 22px;
            font-weight: bold;
            color: #fff;
            text-shadow: 0 2px 10px rgba(0,0,0,0.5);
            margin-bottom: 8px;
        }
        .treasure-result .treasure-points {
            font-size: 42px;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 0 0 20px rgba(255,215,0,0.6), 0 4px 12px rgba(0,0,0,0.4);
            animation: pointsFloat 1.5s ease-in-out infinite alternate;
        }
        .treasure-result .treasure-points span {
            font-size: 18px;
            color: rgba(255,255,255,0.8);
            margin-left: 4px;
        }
        .treasure-result .treasure-close-hint {
            margin-top: 20px;
            font-size: 13px;
            color: rgba(255,255,255,0.5);
        }
        /* 粒子 */
        .treasure-particles {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 0; height: 0;
            z-index: 1;
        }
        .treasure-particle {
            position: absolute;
            border-radius: 50%;
            opacity: 0;
        }
        .treasure-particle.animate {
            animation: particleFly 1s ease-out forwards;
        }
        /* 光线 */
        .treasure-rays {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 300px; height: 300px;
            opacity: 0;
            animation: raysAppear 0.8s 0.6s ease-out forwards;
        }
        .treasure-ray {
            position: absolute;
            top: 50%; left: 50%;
            width: 3px; height: 120px;
            transform-origin: top center;
            background: linear-gradient(to bottom, rgba(255,215,0,0.6), transparent);
        }
        @keyframes chestBounce {
            0% { transform: scale(0.3) translateY(40px); opacity: 0; }
            50% { transform: scale(1.1) translateY(-10px); }
            70% { transform: scale(0.95) translateY(3px); }
            100% { transform: scale(1) translateY(0); opacity: 1; }
        }
        @keyframes lidOpen {
            0% { transform: rotateX(0deg); }
            60% { transform: rotateX(-110deg); }
            80% { transform: rotateX(-95deg); }
            100% { transform: rotateX(-100deg); }
        }
        @keyframes glowPulse {
            0% { opacity: 0; transform: translate(-50%, -50%) scale(0.3); }
            50% { opacity: 1; }
            100% { opacity: 0.6; transform: translate(-50%, -50%) scale(1.5); }
        }
        @keyframes resultFadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes pointsFloat {
            0% { transform: translateY(0); }
            100% { transform: translateY(-6px); }
        }
        @keyframes particleFly {
            0% { opacity: 1; transform: translate(0, 0) scale(1); }
            100% { opacity: 0; transform: translate(var(--px), var(--py)) scale(0); }
        }
        @keyframes raysAppear {
            0% { opacity: 0; transform: translate(-50%, -50%) scale(0.5) rotate(0deg); }
            100% { opacity: 0.5; transform: translate(-50%, -50%) scale(1) rotate(30deg); }
        }

        /* 老虎机弹窗 */
        .slot-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.75);
            z-index: 99999;
            justify-content: center;
            align-items: center;
        }
        .slot-overlay.show { display: flex; }
        .slot-machine {
            background: linear-gradient(180deg, #2d1b4e 0%, #1a0f2e 100%);
            border-radius: 20px;
            padding: 30px 24px 24px;
            width: 340px;
            position: relative;
            box-shadow: 0 0 40px rgba(102,126,234,0.4), 0 20px 60px rgba(0,0,0,0.5);
            border: 2px solid rgba(255,215,0,0.3);
        }
        .slot-machine::before {
            content: '🎰';
            position: absolute;
            top: -28px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 36px;
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
        }
        .slot-title {
            text-align: center;
            color: #ffd700;
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 20px;
            text-shadow: 0 2px 8px rgba(255,215,0,0.4);
        }
        .slot-reels {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-bottom: 20px;
            position: relative;
        }
        .slot-reel {
            width: 80px;
            height: 80px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 50%, #1a1a2e 100%);
            border-radius: 12px;
            border: 2px solid rgba(255,215,0,0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            overflow: hidden;
            position: relative;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.5);
        }
        .slot-reel .reel-inner {
            transition: none;
        }
        .slot-reel.spinning .reel-inner {
            animation: reelSpin 0.1s linear infinite;
        }
        .slot-reel.stopped {
            border-color: rgba(255,215,0,0.8);
            box-shadow: inset 0 0 20px rgba(0,0,0,0.5), 0 0 15px rgba(255,215,0,0.3);
        }
        .slot-reel.winner {
            border-color: #ffd700;
            box-shadow: inset 0 0 20px rgba(0,0,0,0.5), 0 0 25px rgba(255,215,0,0.6);
            animation: reelWin 0.5s ease-in-out 3;
        }
        .slot-line {
            position: absolute;
            top: 50%;
            left: -4px;
            right: -4px;
            height: 2px;
            background: rgba(255,215,0,0.6);
            transform: translateY(-50%);
            z-index: 2;
        }
        .slot-line::before, .slot-line::after {
            content: '';
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 0; height: 0;
        }
        .slot-line::before {
            left: 0;
            border-top: 6px solid transparent;
            border-bottom: 6px solid transparent;
            border-left: 8px solid rgba(255,215,0,0.8);
        }
        .slot-line::after {
            right: 0;
            border-top: 6px solid transparent;
            border-bottom: 6px solid transparent;
            border-right: 8px solid rgba(255,215,0,0.8);
        }
        .slot-btn {
            display: block;
            width: 100%;
            padding: 14px;
            font-size: 18px;
            font-weight: bold;
            color: #1a0f2e;
            background: linear-gradient(180deg, #ffd700 0%, #ffaa00 100%);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(255,215,0,0.4);
            margin-bottom: 12px;
        }
        .slot-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(255,215,0,0.6); }
        .slot-btn:disabled {
            background: linear-gradient(180deg, #666 0%, #444 100%);
            color: #999;
            cursor: not-allowed;
            box-shadow: none;
        }
        .slot-btn:disabled:hover { transform: none; }
        .slot-result {
            text-align: center;
            min-height: 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .slot-result .result-text {
            font-size: 16px;
            color: rgba(255,255,255,0.7);
        }
        .slot-result .result-points {
            font-size: 36px;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 0 0 20px rgba(255,215,0,0.6);
        }
        .slot-result .result-points span {
            font-size: 14px;
            color: rgba(255,255,255,0.6);
        }
        .slot-result .result-none {
            font-size: 16px;
            color: rgba(255,255,255,0.5);
        }
        .slot-close-hint {
            text-align: center;
            font-size: 12px;
            color: rgba(255,255,255,0.3);
            margin-top: 8px;
        }
        @keyframes reelSpin {
            0% { transform: translateY(-100%); }
            100% { transform: translateY(100%); }
        }
        @keyframes reelWin {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }
    </style>
</head>
<body>
<div>
    <div class="signin-page">
        <!-- 签到状态卡片 -->
        <div class="status-card">
            <div class="continuous-label">连续签到</div>
            <div class="continuous-days" id="continuousDays">0<span>天</span></div>
            <div class="signin-btn-wrap">
                <button class="btn-signin" id="btnSignin"><i class="fa fa-check-circle"></i> 立即签到</button>
            </div>
        </div>

        <!-- 当月签到日历 -->
        <div class="calendar-card">
            <div class="calendar-header">
                <div class="month-nav">
                    <button id="prevMonth" title="上一月"><i class="fa fa-chevron-left"></i></button>
                </div>
                <div class="month-title" id="monthTitle"></div>
                <div class="month-nav">
                    <button id="nextMonth" title="下一月"><i class="fa fa-chevron-right"></i></button>
                </div>
            </div>
            <div class="calendar-weekdays">
                <span>日</span><span>一</span><span>二</span><span>三</span><span>四</span><span>五</span><span>六</span>
            </div>
            <div class="calendar-days" id="calendarDays"></div>
        </div>

        <!-- 签到奖励说明 -->
        <div class="reward-card">
            <div class="reward-title"><i class="fa fa-gift"></i> 7天阶梯奖励</div>
            <div class="reward-grid" id="rewardGrid"></div>
        </div>
    </div>
</div>

<!-- 宝箱动画 -->
<div class="treasure-overlay" id="treasureOverlay">
    <div class="treasure-rays" id="treasureRays"></div>
    <div class="treasure-particles" id="treasureParticles"></div>
    <div class="treasure-scene">
        <div class="treasure-glow" id="treasureGlow"></div>
        <div class="treasure-chest" id="treasureChest">
            <div class="chest-lid"></div>
            <div class="chest-body"></div>
        </div>
        <div class="treasure-result">
            <div class="treasure-name" id="treasureName"></div>
            <div class="treasure-points" id="treasurePoints"></div>
            <div class="treasure-close-hint">点击任意位置关闭</div>
        </div>
    </div>
</div>

<!-- 老虎机弹窗 -->
<div class="slot-overlay" id="slotOverlay">
    <div class="slot-machine">
        <div class="slot-title">幸运老虎机</div>
        <div class="slot-reels">
            <div class="slot-line"></div>
            <div class="slot-reel" id="slotReel1"><div class="reel-inner">🎰</div></div>
            <div class="slot-reel" id="slotReel2"><div class="reel-inner">🎰</div></div>
            <div class="slot-reel" id="slotReel3"><div class="reel-inner">🎰</div></div>
        </div>
        <button class="slot-btn" id="slotBtn">拉杆抽奖</button>
        <div class="slot-result" id="slotResult"></div>
        <div class="slot-close-hint" id="slotCloseHint" style="display:none;">点击任意位置关闭</div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var currentYear = new Date().getFullYear();
    var currentMonth = new Date().getMonth() + 1;
    var signedDates = [];
    var continuousDays = 0;
    var signedToday = false;
    var slotMachineData = null; // 存储老虎机结果数据
    var slotIcons = {}; // 图案symbol -> icon映射
    var slotSpinning = false;

    // 页面加载获取签到状态
    loadStatus();

    function loadStatus() {
        $.get('/api/user/cmspro/signin/status', function(res) {
            if (res.code === 0 && res.data) {
                signedToday = res.data.signed_today;
                continuousDays = res.data.continuous_days || 0;
                $('#continuousDays').html(continuousDays + '<span>天</span>');
                updateSigninBtn();
                // 当月记录
                if (res.data.monthly_records) {
                    signedDates = res.data.monthly_records.map(function(r) {
                        return r.sign_date;
                    });
                }
                renderCalendar();
            }
        });
    }

    function updateSigninBtn() {
        var btn = $('#btnSignin');
        if (signedToday) {
            btn.addClass('disabled').html('<i class="fa fa-check-circle"></i> 已签到').prop('disabled', true);
        } else {
            btn.removeClass('disabled').html('<i class="fa fa-check-circle"></i> 立即签到').prop('disabled', false);
        }
    }

    // 签到按钮点击
    $('#btnSignin').on('click', function() {
        if (signedToday) return;
        var btn = $(this);
        btn.addClass('disabled').html('<i class="fa fa-spinner fa-spin"></i> 签到中...').prop('disabled', true);

        $.ajax({
            url: '/api/user/cmspro/signin/do',
            method: 'POST',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    signedToday = true;
                    continuousDays = res.data.continuous_days || 0;
                    $('#continuousDays').html(continuousDays + '<span>天</span>');
                    updateSigninBtn();

                    // 添加今日到已签到日期
                    var todayStr = formatDate(new Date());
                    if (signedDates.indexOf(todayStr) === -1) {
                        signedDates.push(todayStr);
                    }
                    renderCalendar();

                    // 显示签到结果
                    var msg = '签到成功！获得 ' + res.data.reward_points + ' 积分';
                    if (res.data.slot_machine_triggered && res.data.slot_machine) {
                        slotMachineData = res.data.slot_machine;
                        showSlotMachine();
                    } else if (res.data.treasure_triggered) {
                        showTreasureAnimation(res.data.treasure_points, res.data.treasure_name);
                    } else {
                        layer.msg(msg, { icon: 1, time: 2000 });
                    }
                } else {
                    layer.msg(res.message || '签到失败', { icon: 2 });
                    updateSigninBtn();
                }
            },
            error: function() {
                layer.msg('网络错误，请重试', { icon: 2 });
                updateSigninBtn();
            }
        });
    });

    // 宝箱动画
    var treasureCloseTimer = null;

    function getTreasureType(name) {
        if (!name) return 'gold';
        if (name.indexOf('铜') !== -1) return 'copper';
        if (name.indexOf('银') !== -1) return 'silver';
        if (name.indexOf('金') !== -1) return 'gold';
        if (name.indexOf('钻石') !== -1) return 'diamond';
        return 'gold';
    }

    function getTreasureColor(type) {
        var colors = {
            copper: ['#cd7f32', '#a0522d', '#b87333'],
            silver: ['#c0c0c0', '#e8e8e8', '#a8a8a8'],
            gold: ['#ffd700', '#ffaa00', '#ffe44d'],
            diamond: ['#7dd3e8', '#b9f2ff', '#e0f7ff']
        };
        return colors[type] || colors.gold;
    }

    function showTreasureAnimation(points, name) {
        var type = getTreasureType(name);
        var colors = getTreasureColor(type);

        // 设置宝箱类型样式
        var chest = $('#treasureChest');
        chest.attr('class', 'treasure-chest chest-' + type);

        // 设置光晕
        var glow = $('#treasureGlow');
        glow.attr('class', 'treasure-glow glow-' + type);

        // 设置结果文字
        $('#treasureName').text(name || '神秘宝箱');
        $('#treasurePoints').html('+' + points + '<span>积分</span>');

        // 生成光线
        var raysHtml = '';
        for (var i = 0; i < 12; i++) {
            var angle = (i * 30);
            raysHtml += '<div class="treasure-ray" style="transform: rotate(' + angle + 'deg);"></div>';
        }
        $('#treasureRays').html(raysHtml);

        // 生成粒子
        var particlesHtml = '';
        for (var p = 0; p < 20; p++) {
            var px = (Math.random() - 0.5) * 300;
            var py = (Math.random() - 0.5) * 300;
            var size = Math.random() * 8 + 4;
            var color = colors[Math.floor(Math.random() * colors.length)];
            var delay = (Math.random() * 0.5 + 0.4).toFixed(2);
            particlesHtml += '<div class="treasure-particle" style="'
                + 'width:' + size + 'px;height:' + size + 'px;'
                + 'background:' + color + ';'
                + '--px:' + px + 'px;--py:' + py + 'px;'
                + 'animation-delay:' + delay + 's;'
                + 'box-shadow: 0 0 6px ' + color + ';'
                + '"></div>';
        }
        $('#treasureParticles').html(particlesHtml);

        // 显示遮罩
        $('#treasureOverlay').addClass('show');

        // 延迟触发粒子动画
        setTimeout(function() {
            $('#treasureParticles .treasure-particle').addClass('animate');
        }, 400);

        // 点击关闭
        $('#treasureOverlay').off('click').on('click', function() {
            closeTreasure();
        });

        // 自动关闭
        treasureCloseTimer = setTimeout(function() {
            closeTreasure();
        }, 5000);
    }

    function closeTreasure() {
        if (treasureCloseTimer) {
            clearTimeout(treasureCloseTimer);
            treasureCloseTimer = null;
        }
        $('#treasureOverlay').removeClass('show');
        layer.msg('签到成功！宝箱奖励已发放', { icon: 1, time: 2000 });
    }

    // 加载老虎机图案配置
    function loadSlotIcons() {
        $.get('/api/user/cmspro/signin/slots', function(res) {
            if (res.code === 0 && res.data) {
                slotIcons = {};
                for (var i = 0; i < res.data.length; i++) {
                    slotIcons[res.data[i].symbol] = res.data[i].icon;
                }
            }
        });
    }
    loadSlotIcons();

    // 显示老虎机弹窗
    function showSlotMachine() {
        if (!slotMachineData) return;
        // 重置状态
        $('#slotReel1, #slotReel2, #slotReel3').removeClass('spinning stopped winner');
        $('#slotReel1 .reel-inner, #slotReel2 .reel-inner, #slotReel3 .reel-inner').text('🎰');
        $('#slotBtn').prop('disabled', false).text('拉杆抽奖');
        $('#slotResult').html('');
        $('#slotCloseHint').hide();
        slotSpinning = false;
        // 显示弹窗
        $('#slotOverlay').addClass('show');
    }

    // 拉杆抽奖
    $('#slotBtn').on('click', function() {
        if (slotSpinning || !slotMachineData) return;
        slotSpinning = true;
        $(this).prop('disabled', true).text('抽奖中...');

        var data = slotMachineData;
        var symbols = data.symbols || [];
        var icons = data.icons || [];

        // 获取每个轴的图标
        var icon1 = icons[0] || slotIcons[symbols[0]] || '🎰';
        var icon2 = icons[1] || slotIcons[symbols[1]] || '🎰';
        var icon3 = icons[2] || slotIcons[symbols[2]] || '🎰';

        // 开始滚动动画
        $('#slotReel1, #slotReel2, #slotReel3').addClass('spinning');
        $('#slotReel1, #slotReel2, #slotReel3').removeClass('stopped winner');

        // 轴1停止
        setTimeout(function() {
            $('#slotReel1').removeClass('spinning').addClass('stopped');
            $('#slotReel1 .reel-inner').text(icon1);
        }, 1000);

        // 轴2停止
        setTimeout(function() {
            $('#slotReel2').removeClass('spinning').addClass('stopped');
            $('#slotReel2 .reel-inner').text(icon2);
        }, 1300);

        // 轴3停止
        setTimeout(function() {
            $('#slotReel3').removeClass('spinning').addClass('stopped');
            $('#slotReel3 .reel-inner').text(icon3);

            // 显示结果
            setTimeout(function() {
                showSlotResult(data);
            }, 300);
        }, 1600);
    });

    // 显示老虎机结果
    function showSlotResult(data) {
        var matchType = data.match_type || 'none';
        var points = data.points || 0;
        var matchName = data.match_symbol_name || '';

        if (matchType === 'three') {
            // 三连大奖
            var reelIds = ['#slotReel1', '#slotReel2', '#slotReel3'];
            for (var i = 0; i < reelIds.length; i++) {
                $(reelIds[i]).addClass('winner');
            }
            $('#slotResult').html(
                '<div class="result-text">三连大奖！</div>'
                + '<div class="result-points">+' + points + '<span>积分</span></div>'
            );
        } else if (matchType === 'two') {
            // 两连小奖
            $('#slotResult').html(
                '<div class="result-text">' + matchName + ' 两连</div>'
                + '<div class="result-points">+' + points + '<span>积分</span></div>'
            );
        } else {
            // 未中奖
            $('#slotResult').html(
                '<div class="result-none">再接再厉，明天继续！</div>'
            );
        }

        $('#slotBtn').text('关闭');
        $('#slotBtn').prop('disabled', false);
        $('#slotCloseHint').show();
        slotSpinning = false;

        // 修改按钮为关闭功能
        $('#slotBtn').off('click').on('click', function() {
            closeSlotMachine();
        });
    }

    // 关闭老虎机
    function closeSlotMachine() {
        $('#slotOverlay').removeClass('show');
        // 恢复按钮事件
        $('#slotBtn').off('click').on('click', function() {
            if (slotSpinning || !slotMachineData) return;
        });
        var totalPoints = slotMachineData ? (slotMachineData.points || 0) : 0;
        if (totalPoints > 0) {
            layer.msg('签到成功！老虎机奖励已发放', { icon: 1, time: 2000 });
        } else {
            layer.msg('签到成功！', { icon: 1, time: 2000 });
        }
        slotMachineData = null;
    }

    // 点击遮罩关闭老虎机
    $('#slotOverlay').on('click', function(e) {
        if ($(e.target).closest('.slot-machine').length === 0) {
            if (!slotSpinning) closeSlotMachine();
        }
    });

    // 日历渲染
    function renderCalendar() {
        var year = currentYear;
        var month = currentMonth;
        $('#monthTitle').text(year + '年' + month + '月');

        var firstDay = new Date(year, month - 1, 1).getDay();
        var daysInMonth = new Date(year, month, 0).getDate();
        var today = new Date();
        var todayStr = formatDate(today);

        var html = '';
        // 上月补位
        var prevMonthDays = new Date(year, month - 1, 0).getDate();
        for (var i = firstDay - 1; i >= 0; i--) {
            html += '<div class="calendar-day other-month">' + (prevMonthDays - i) + '</div>';
        }
        // 本月日期
        for (var d = 1; d <= daysInMonth; d++) {
            var dateStr = year + '-' + padZero(month) + '-' + padZero(d);
            var classes = 'calendar-day';
            if (dateStr === todayStr) classes += ' today';
            if (signedDates.indexOf(dateStr) !== -1) classes += ' signed';
            html += '<div class="' + classes + '">' + d + '</div>';
        }
        // 下月补位
        var totalCells = firstDay + daysInMonth;
        var remaining = totalCells % 7 === 0 ? 0 : 7 - (totalCells % 7);
        for (var r = 1; r <= remaining; r++) {
            html += '<div class="calendar-day other-month">' + r + '</div>';
        }

        $('#calendarDays').html(html);
    }

    // 月份切换
    $('#prevMonth').on('click', function() {
        currentMonth--;
        if (currentMonth < 1) { currentMonth = 12; currentYear--; }
        loadMonthRecords();
    });

    $('#nextMonth').on('click', function() {
        currentMonth++;
        if (currentMonth > 12) { currentMonth = 1; currentYear++; }
        loadMonthRecords();
    });

    function loadMonthRecords() {
        var monthStr = currentYear + '-' + padZero(currentMonth);
        $.get('/api/user/cmspro/signin/monthly', { month: monthStr }, function(res) {
            if (res.code === 0 && res.data) {
                signedDates = res.data.map(function(r) {
                    return r.sign_date;
                });
            } else {
                signedDates = [];
            }
            renderCalendar();
        });
    }

    // 奖励说明（从后端获取实际配置）
    function renderRewardGrid() {
        $.get('/api/user/cmspro/signin/rewards', function(res) {
            var rewards = [];
            if (res.code === 0 && res.data && res.data.length > 0) {
                rewards = res.data;
            } else {
                // 后端不可用时使用默认值
                rewards = [
                    {day:1,points:5},{day:2,points:5},{day:3,points:10},
                    {day:4,points:5},{day:5,points:5},{day:6,points:10},{day:7,points:20}
                ];
            }
            var html = '';
            for (var i = 0; i < 7; i++) {
                var r = rewards[i] || {day: i+1, points: 0};
                var isActive = continuousDays > 0 && ((continuousDays - 1) % 7) + 1 === r.day;
                html += '<div class="reward-item' + (isActive ? ' active' : '') + '">';
                html += '<div class="reward-day">第' + r.day + '天</div>';
                html += '<div class="reward-points">' + r.points + '</div>';
                html += '</div>';
            }
            $('#rewardGrid').html(html);
        });
    }

    function formatDate(date) {
        return date.getFullYear() + '-' + padZero(date.getMonth() + 1) + '-' + padZero(date.getDate());
    }

    function padZero(n) {
        return n < 10 ? '0' + n : '' + n;
    }

    renderRewardGrid();
});
</script>
</body>
</html>
