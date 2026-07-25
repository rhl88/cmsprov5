<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>小兔口算成长记 - 应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .settings-tabs { display:flex; border-bottom:2px solid #e6e6e6; margin-bottom:20px; }
        .settings-tabs .tab { padding:10px 25px; font-size:15px; cursor:pointer; border-bottom:2px solid transparent; margin-bottom:-2px; color:#666; transition:all 0.2s; }
        .settings-tabs .tab:hover { color:#1e9fff; }
        .settings-tabs .tab.active { color:#1e9fff; font-weight:bold; border-bottom-color:#1e9fff; }
        .tab-content { display:none; }
        .tab-content.active { display:block; }
        .settings-section { margin-bottom: 20px; }
        .settings-section .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 15px; }
        .settings-item { margin-bottom: 15px; }
        .settings-item .item-label { display: inline-block; width: 180px; text-align: right; padding-right: 10px; color: #333; font-weight: 500; }
        .settings-item .item-tips { color: #999; font-size: 12px; margin-top: 4px; padding-left: 190px; }
        .settings-item .layui-input { width: 400px; }
        .settings-item .layui-textarea { width: 400px; }
        .settings-item .layui-form-select { width: 400px; }
        .settings-item .layui-form-select .layui-input { width: 100%; }
        .settings-item .layui-form-switch { margin-top: 6px; }
        .btn-area { padding: 20px 0 20px 190px; }
        .sound-preview { display:inline-flex; align-items:center; gap:8px; }
        .sound-preview .btn-preview { padding:4px 12px; font-size:13px; border-radius:4px; cursor:pointer; border:1px solid #1e9fff; color:#1e9fff; background:#fff; }
        .sound-preview .btn-preview:hover { background:#1e9fff; color:#fff; }
    </style>
</head>
<body>
<div class="pear-container" style="padding: 15px;">
    <!-- Tab 切换 -->
    <div class="settings-tabs">
        <div class="tab active" data-tab="default">默认设置</div>
        <div class="tab" data-tab="checkin">签到奖励</div>
        <div class="tab" data-tab="pet">宠物状态</div>
        <div class="tab" data-tab="sound">音效设置</div>
    </div>

    <form class="layui-form" lay-filter="settingsForm">
        <div class="layui-card">
            <div class="layui-card-body" style="padding: 20px;">

                <!-- ========== 默认设置 Tab ========== -->
                <div class="tab-content active" id="tab-default">
                    <!-- 游戏设置 -->
                    <div class="settings-section">
                        <div class="section-title">游戏设置</div>
                        <div class="settings-item">
                            <label class="item-label">每日喂食目标(次)</label>
                            <input type="number" name="daily_feeding_target" class="layui-input" style="display:inline-block;" min="1" max="50" placeholder="如10">
                            <div class="item-tips">每日目标喂食次数，系统自动计算每日标准轮次 = 喂食目标 × 碎片合成数</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">达成目标碎片翻倍倍数</label>
                            <input type="number" name="target_bonus_fragment_multiplier" class="layui-input" style="display:inline-block;" min="1" max="5" placeholder="如2">
                            <div class="item-tips">达成今日喂食目标后，后续答题获得的碎片数翻倍倍数（1=不翻倍，2=双倍，3=三倍）</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">每日标准轮次</label>
                            <input type="number" name="daily_standard_rounds" class="layui-input" style="display:inline-block;background:#f2f2f2;cursor:not-allowed;" readonly>
                            <div class="item-tips">自动计算 = 每日喂食目标 × 碎片合成数，达标此轮次触发翻倍大奖</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">碎片合成食物数</label>
                            <input type="number" name="fragments_per_food" class="layui-input" style="display:inline-block;" min="2" max="20" placeholder="如5">
                            <div class="item-tips">合成1份食物所需的同类碎片数量</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">每轮题目数</label>
                            <input type="number" name="questions_per_round" class="layui-input" style="display:inline-block;" min="3" max="20" placeholder="请输入题数">
                            <div class="item-tips">每轮闯关包含的口算题数</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">每轮疲劳度增量</label>
                            <input type="number" name="fatigue_per_round" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如25">
                            <div class="item-tips">每完成一轮闯关增加的疲劳度，疲劳度过高会禁止开始新一轮</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">每日补救上限</label>
                            <input type="number" name="remedy_limit_per_day" class="layui-input" style="display:inline-block;" min="0" max="10" placeholder="请输入次数">
                            <div class="item-tips">每日最多使用补救关次数</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">升级所需连续达标轮次</label>
                            <input type="number" name="consecutive_for_upgrade" class="layui-input" style="display:inline-block;" min="1" max="50" placeholder="请输入轮次">
                            <div class="item-tips">时限缩短需要连续达标的轮次</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">卡壳天数阈值</label>
                            <input type="number" name="stuck_days_threshold" class="layui-input" style="display:inline-block;" min="1" max="60" placeholder="请输入天数">
                            <div class="item-tips">连续无法升级的天数触发复习关</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">初始时限(秒)</label>
                            <input type="number" name="initial_time_limit" class="layui-input" style="display:inline-block;" min="3" max="60" placeholder="请输入秒数">
                            <div class="item-tips">每个题库等级的初始每题限时</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">最低时限(秒)</label>
                            <input type="number" name="min_time_limit" class="layui-input" style="display:inline-block;" min="1" max="10" placeholder="请输入秒数">
                            <div class="item-tips">时限压缩的最低值</div>
                        </div>
                    </div>
                    <!-- 防刷设置 -->
                    <div class="settings-section">
                        <div class="section-title">防刷设置</div>
                        <div class="settings-item">
                            <label class="item-label">每日闯关上限</label>
                            <input type="number" name="daily_rounds_limit" class="layui-input" style="display:inline-block;" min="0" max="200" placeholder="请输入轮数，0为不限制">
                            <div class="item-tips">每日最多可闯关轮数（含补救关），设为0则不限制，建议30</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">最低单题用时(秒)</label>
                            <input type="number" name="min_seconds_per_question" class="layui-input" style="display:inline-block;" min="0.1" max="5" step="0.1" placeholder="如0.5">
                            <div class="item-tips">每道题最少答题秒数，低于此值视为异常，建议0.5秒</div>
                        </div>
                    </div>
                    <!-- 兔子设置 -->
                    <div class="settings-section">
                        <div class="section-title">宠物设置</div>
                        <div class="settings-item">
                            <label class="item-label">初始体重(g)</label>
                            <input type="number" name="initial_weight" class="layui-input" style="display:inline-block;" min="50" max="500" placeholder="请输入克数">
                            <div class="item-tips">宠物初始体重（50~500g），修改后自动联动体重上限 = 初始体重 + 2100g</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">体重上限(g)</label>
                            <input type="number" name="max_weight" class="layui-input" style="display:inline-block;background:#f2f2f2;cursor:not-allowed;" readonly>
                            <div class="item-tips">自动 = 初始体重 + 2100g（三期总增重），不可手动修改</div>
                        </div>
                    </div>
                    <!-- 访问设置 -->
                    <div class="settings-section">
                        <div class="section-title">访问设置</div>
                        <div class="settings-item">
                            <label class="item-label">访问模式</label>
                            <div class="layui-input-inline" style="width:400px;">
                                <select name="access_mode">
                                    <option value="path">路径前缀</option>
                                    <option value="domain">子域名绑定</option>
                                </select>
                            </div>
                            <div class="item-tips">路径前缀模式：通过 /rabbitmath/ 访问；子域名模式：通过子域名访问</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">绑定域名</label>
                            <input type="text" name="access_domain" class="layui-input" style="display:inline-block;" placeholder="子域名模式下生效，如 rabbitmath.example.com">
                            <div class="item-tips">子域名模式下生效，支持多域名绑定，以英文逗号分隔。需在 DNS 中添加解析</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">路径前缀</label>
                            <input type="text" name="access_path" class="layui-input" style="display:inline-block;" placeholder="路径前缀模式下生效，如 rabbitmath">
                            <div class="item-tips">路径前缀模式下生效，如设置为 rabbitmath 则通过 /rabbitmath/ 访问</div>
                        </div>
                    </div>
                </div>

                <!-- ========== 签到奖励 Tab ========== -->
                <div class="tab-content" id="tab-checkin">
                    <div class="settings-section">
                        <div class="section-title">基础签到奖励</div>
                        <div class="settings-item">
                            <label class="item-label">签到掉落食物概率(%)</label>
                            <input type="number" name="checkin_food_drop_rate" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如5">
                            <div class="item-tips">每日签到时掉落完整食物的概率，其余概率掉落碎片</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">连续7天奖励</div>
                        <div class="settings-item">
                            <label class="item-label">碎片奖励数量</label>
                            <input type="number" name="ck7d_frag" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如5">
                            <div class="item-tips">连续签到7天奖励的碎片数量</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">食物奖励数量</label>
                            <input type="number" name="ck7d_food" class="layui-input" style="display:inline-block;" min="0" max="50" placeholder="如1">
                            <div class="item-tips">连续签到7天奖励的食物数量</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">连续30天奖励</div>
                        <div class="settings-item">
                            <label class="item-label">碎片奖励数量</label>
                            <input type="number" name="ck30d_frag" class="layui-input" style="display:inline-block;" min="0" max="200" placeholder="如20">
                            <div class="item-tips">连续签到30天奖励的碎片数量</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">食物奖励数量</label>
                            <input type="number" name="ck30d_food" class="layui-input" style="display:inline-block;" min="0" max="50" placeholder="如3">
                            <div class="item-tips">连续签到30天奖励的食物数量</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">连续60天奖励</div>
                        <div class="settings-item">
                            <label class="item-label">碎片奖励数量</label>
                            <input type="number" name="ck60d_frag" class="layui-input" style="display:inline-block;" min="0" max="500" placeholder="如50">
                            <div class="item-tips">连续签到60天奖励的碎片数量</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">食物奖励数量</label>
                            <input type="number" name="ck60d_food" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如5">
                            <div class="item-tips">连续签到60天奖励的食物数量</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">连续100天奖励</div>
                        <div class="settings-item">
                            <label class="item-label">碎片奖励数量</label>
                            <input type="number" name="ck100d_frag" class="layui-input" style="display:inline-block;" min="0" max="1000" placeholder="如100">
                            <div class="item-tips">连续签到100天奖励的碎片数量</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">食物奖励数量</label>
                            <input type="number" name="ck100d_food" class="layui-input" style="display:inline-block;" min="0" max="200" placeholder="如10">
                            <div class="item-tips">连续签到100天奖励的食物数量</div>
                        </div>
                    </div>
                </div>

                <!-- ========== 宠物状态 Tab ========== -->
                <div class="tab-content" id="tab-pet">
                    <div class="settings-section">
                        <div class="section-title">状态衰减速率</div>
                        <div class="settings-item">
                            <label class="item-label">饱腹度每小时衰减</label>
                            <input type="number" name="decay_rate_hunger" class="layui-input" style="display:inline-block;" min="0" max="50" placeholder="如5">
                            <div class="item-tips">饱腹度每小时的衰减值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">心情值每小时衰减</label>
                            <input type="number" name="decay_rate_mood" class="layui-input" style="display:inline-block;" min="0" max="50" placeholder="如3">
                            <div class="item-tips">心情值每小时的衰减值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">清洁度每小时衰减</label>
                            <input type="number" name="decay_rate_cleanliness" class="layui-input" style="display:inline-block;" min="0" max="50" placeholder="如2">
                            <div class="item-tips">清洁度每小时的衰减值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">疲劳度每小时恢复</label>
                            <input type="number" name="decay_rate_fatigue" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如10">
                            <div class="item-tips">疲劳度每小时的恢复值（休息时）</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">喂食恢复</div>
                        <div class="settings-item">
                            <label class="item-label">喂食恢复饱腹度</label>
                            <input type="number" name="feed_hunger_gain" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如30">
                            <div class="item-tips">每次喂食恢复的饱腹度</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">互动效果</div>
                        <div class="settings-item">
                            <label class="item-label">摸头恢复心情值</label>
                            <input type="number" name="interact_pet_mood_gain" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如15">
                            <div class="item-tips">摸头互动恢复的心情值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">摸头冷却(秒)</label>
                            <input type="number" name="interact_pet_cooldown" class="layui-input" style="display:inline-block;" min="0" max="300" placeholder="如5">
                            <div class="item-tips">摸头互动的冷却时间</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">抱抱恢复心情值</label>
                            <input type="number" name="interact_hug_mood_gain" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如20">
                            <div class="item-tips">抱抱互动恢复的心情值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">抱抱降低疲劳度</label>
                            <input type="number" name="interact_hug_fatigue_reduce" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如10">
                            <div class="item-tips">抱抱互动降低的疲劳度</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">抱抱冷却(秒)</label>
                            <input type="number" name="interact_hug_cooldown" class="layui-input" style="display:inline-block;" min="0" max="300" placeholder="如10">
                            <div class="item-tips">抱抱互动的冷却时间</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">洗澡恢复清洁度</label>
                            <input type="number" name="interact_bath_clean_gain" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如50">
                            <div class="item-tips">洗澡互动恢复的清洁度</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">洗澡冷却(秒)</label>
                            <input type="number" name="interact_bath_cooldown" class="layui-input" style="display:inline-block;" min="0" max="600" placeholder="如30">
                            <div class="item-tips">洗澡互动的冷却时间</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">亲吻恢复心情值</label>
                            <input type="number" name="interact_kiss_mood_gain" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如25">
                            <div class="item-tips">亲吻互动恢复的心情值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">亲吻冷却(秒)</label>
                            <input type="number" name="interact_kiss_cooldown" class="layui-input" style="display:inline-block;" min="0" max="300" placeholder="如15">
                            <div class="item-tips">亲吻互动的冷却时间</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">抚摸恢复心情值</label>
                            <input type="number" name="interact_stroke_mood_gain" class="layui-input" style="display:inline-block;" min="0" max="50" placeholder="如5">
                            <div class="item-tips">抚摸（长按）互动恢复的心情值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">举高高恢复心情值</label>
                            <input type="number" name="interact_lift_mood_gain" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如30">
                            <div class="item-tips">举高高（多点触控）互动恢复的心情值</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">举高高降低疲劳度</label>
                            <input type="number" name="interact_lift_fatigue_reduce" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如15">
                            <div class="item-tips">举高高互动降低的疲劳度</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">举高高冷却(秒)</label>
                            <input type="number" name="interact_lift_cooldown" class="layui-input" style="display:inline-block;" min="0" max="600" placeholder="如60">
                            <div class="item-tips">举高高互动的冷却时间</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">状态阈值</div>
                        <div class="settings-item">
                            <label class="item-label">心情sad阈值</label>
                            <input type="number" name="mood_sad_threshold" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如30">
                            <div class="item-tips">心情值低于此阈值时切换sad动画，并影响碎片产出</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">清洁度dirty阈值</label>
                            <input type="number" name="cleanliness_dirty_threshold" class="layui-input" style="display:inline-block;" min="0" max="100" placeholder="如30">
                            <div class="item-tips">清洁度低于此阈值时显示苍蝇，心情衰减×2</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">疲劳度禁止闯关阈值</label>
                            <input type="number" name="fatigue_block_threshold" class="layui-input" style="display:inline-block;" min="50" max="100" placeholder="如100">
                            <div class="item-tips">疲劳度达到此值时禁止开始新一轮闯关</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">心情低落碎片惩罚</label>
                            <input type="text" name="mood_low_fragment_penalty" class="layui-input" style="display:inline-block;" placeholder="如0.5">
                            <div class="item-tips">心情值低于sad阈值时碎片产出比例（0.5=减半）</div>
                        </div>
                    </div>
                </div>

                <!-- ========== 音效设置 Tab ========== -->
                <div class="tab-content" id="tab-sound">
                    <div class="settings-section">
                        <div class="section-title">音效开关</div>
                        <div class="settings-item">
                            <label class="item-label">启用音效</label>
                            <input type="checkbox" name="sound_enabled" lay-skin="switch" lay-text="开|关" value="1">
                            <div class="item-tips">关闭后所有答题音效将不播放</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">答题音效</div>
                        <div class="settings-item">
                            <label class="item-label">答对音效URL</label>
                            <div class="sound-preview">
                                <input type="text" name="sound_correct_url" class="layui-input" style="display:inline-block;width:320px;" placeholder="如 /apps/cmspro.rabbitmath/sound/correct.mp3">
                                <button type="button" class="btn-preview" data-sound="sound_correct_url"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="item-tips">答对时播放的音效，留空使用默认</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">答错音效URL</label>
                            <div class="sound-preview">
                                <input type="text" name="sound_wrong_url" class="layui-input" style="display:inline-block;width:320px;" placeholder="如 /apps/cmspro.rabbitmath/sound/wrong.mp3">
                                <button type="button" class="btn-preview" data-sound="sound_wrong_url"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="item-tips">答错时播放的音效，留空使用默认</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">超时音效URL</label>
                            <div class="sound-preview">
                                <input type="text" name="sound_timeout_url" class="layui-input" style="display:inline-block;width:320px;" placeholder="如 /apps/cmspro.rabbitmath/sound/timeout.mp3">
                                <button type="button" class="btn-preview" data-sound="sound_timeout_url"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="item-tips">答题超时时播放的音效，留空使用默认</div>
                        </div>
                    </div>
                    <div class="settings-section">
                        <div class="section-title">闯关音效</div>
                        <div class="settings-item">
                            <label class="item-label">达标庆祝音效URL</label>
                            <div class="sound-preview">
                                <input type="text" name="sound_pass_url" class="layui-input" style="display:inline-block;width:320px;" placeholder="如 /apps/cmspro.rabbitmath/sound/pass.mp3">
                                <button type="button" class="btn-preview" data-sound="sound_pass_url"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="item-tips">一轮全部答对（达标）时播放的庆祝音效</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">里程碑音效URL</label>
                            <div class="sound-preview">
                                <input type="text" name="sound_milestone_url" class="layui-input" style="display:inline-block;width:320px;" placeholder="如 /apps/cmspro.rabbitmath/sound/milestone.mp3">
                                <button type="button" class="btn-preview" data-sound="sound_milestone_url"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="item-tips">达到3/6/10轮里程碑时播放的特殊音效</div>
                        </div>
                        <div class="settings-item">
                            <label class="item-label">升级音效URL</label>
                            <div class="sound-preview">
                                <input type="text" name="sound_upgrade_url" class="layui-input" style="display:inline-block;width:320px;" placeholder="如 /apps/cmspro.rabbitmath/sound/upgrade.mp3">
                                <button type="button" class="btn-preview" data-sound="sound_upgrade_url"><i class="fa fa-play"></i></button>
                            </div>
                            <div class="item-tips">时限缩短或题库升级时播放的音效</div>
                        </div>
                    </div>
                </div>

                <div class="btn-area">
                    <button class="layui-btn" lay-submit lay-filter="saveSettings"><i class="layui-icon layui-icon-ok"></i> 保存设置</button>
                </div>

            </div>
        </div>
    </form>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // Tab 切换
    $('.settings-tabs .tab').on('click', function(){
        var tab = $(this).data('tab');
        $('.settings-tabs .tab').removeClass('active');
        $(this).addClass('active');
        $('.tab-content').removeClass('active');
        $('#tab-' + tab).addClass('active');
    });

    // 音效预览
    $(document).on('click', '.btn-preview', function(){
        var inputName = $(this).data('sound');
        var url = $('input[name="' + inputName + '"]').val();
        if (!url) { layer.msg('请先填写音效URL', {icon:0, time:1000}); return; }
        var audio = new Audio(url);
        audio.play().catch(function(){ layer.msg('音效播放失败，请检查URL', {icon:2, time:1000}); });
    });

    // 加载当前配置
    function loadSettings() {
        $.ajax({
            url: '/admin/cmspro/rabbitmath/api/settings',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    var d = res.data;
                    // 游戏设置
                    if (d.daily_feeding_target !== undefined) $('input[name="daily_feeding_target"]').val(d.daily_feeding_target);
                    if (d.target_bonus_fragment_multiplier !== undefined) $('input[name="target_bonus_fragment_multiplier"]').val(d.target_bonus_fragment_multiplier);
                    if (d.daily_standard_rounds !== undefined) $('input[name="daily_standard_rounds"]').val(d.daily_standard_rounds);
                    if (d.fragments_per_food !== undefined) $('input[name="fragments_per_food"]').val(d.fragments_per_food);
                    if (d.questions_per_round !== undefined) $('input[name="questions_per_round"]').val(d.questions_per_round);
                    if (d.fatigue_per_round !== undefined) $('input[name="fatigue_per_round"]').val(d.fatigue_per_round);
                    if (d.remedy_limit_per_day !== undefined) $('input[name="remedy_limit_per_day"]').val(d.remedy_limit_per_day);
                    if (d.consecutive_for_upgrade !== undefined) $('input[name="consecutive_for_upgrade"]').val(d.consecutive_for_upgrade);
                    if (d.stuck_days_threshold !== undefined) $('input[name="stuck_days_threshold"]').val(d.stuck_days_threshold);
                    if (d.initial_time_limit !== undefined) $('input[name="initial_time_limit"]').val(d.initial_time_limit);
                    if (d.min_time_limit !== undefined) $('input[name="min_time_limit"]').val(d.min_time_limit);
                    // 宠物设置
                    if (d.initial_weight !== undefined) $('input[name="initial_weight"]').val(d.initial_weight);
                    if (d.max_weight !== undefined) $('input[name="max_weight"]').val(d.max_weight);
                    // 访问设置
                    if (d.access_mode !== undefined) $('select[name="access_mode"]').val(d.access_mode);
                    if (d.access_domain !== undefined) $('input[name="access_domain"]').val(d.access_domain);
                    if (d.access_path !== undefined) $('input[name="access_path"]').val(d.access_path);
                    // 签到奖励设置
                    if (d.checkin_food_drop_rate !== undefined) $('input[name="checkin_food_drop_rate"]').val(d.checkin_food_drop_rate);
                    if (d.ck7d_frag !== undefined) $('input[name="ck7d_frag"]').val(d.ck7d_frag);
                    if (d.ck7d_food !== undefined) $('input[name="ck7d_food"]').val(d.ck7d_food);
                    if (d.ck30d_frag !== undefined) $('input[name="ck30d_frag"]').val(d.ck30d_frag);
                    if (d.ck30d_food !== undefined) $('input[name="ck30d_food"]').val(d.ck30d_food);
                    if (d.ck60d_frag !== undefined) $('input[name="ck60d_frag"]').val(d.ck60d_frag);
                    if (d.ck60d_food !== undefined) $('input[name="ck60d_food"]').val(d.ck60d_food);
                    if (d.ck100d_frag !== undefined) $('input[name="ck100d_frag"]').val(d.ck100d_frag);
                    if (d.ck100d_food !== undefined) $('input[name="ck100d_food"]').val(d.ck100d_food);
                    // 宠物状态设置
                    if (d.decay_rate_hunger !== undefined) $('input[name="decay_rate_hunger"]').val(d.decay_rate_hunger);
                    if (d.decay_rate_mood !== undefined) $('input[name="decay_rate_mood"]').val(d.decay_rate_mood);
                    if (d.decay_rate_cleanliness !== undefined) $('input[name="decay_rate_cleanliness"]').val(d.decay_rate_cleanliness);
                    if (d.decay_rate_fatigue !== undefined) $('input[name="decay_rate_fatigue"]').val(d.decay_rate_fatigue);
                    if (d.feed_hunger_gain !== undefined) $('input[name="feed_hunger_gain"]').val(d.feed_hunger_gain);
                    if (d.interact_pet_mood_gain !== undefined) $('input[name="interact_pet_mood_gain"]').val(d.interact_pet_mood_gain);
                    if (d.interact_pet_cooldown !== undefined) $('input[name="interact_pet_cooldown"]').val(d.interact_pet_cooldown);
                    if (d.interact_hug_mood_gain !== undefined) $('input[name="interact_hug_mood_gain"]').val(d.interact_hug_mood_gain);
                    if (d.interact_hug_fatigue_reduce !== undefined) $('input[name="interact_hug_fatigue_reduce"]').val(d.interact_hug_fatigue_reduce);
                    if (d.interact_hug_cooldown !== undefined) $('input[name="interact_hug_cooldown"]').val(d.interact_hug_cooldown);
                    if (d.interact_bath_clean_gain !== undefined) $('input[name="interact_bath_clean_gain"]').val(d.interact_bath_clean_gain);
                    if (d.interact_bath_cooldown !== undefined) $('input[name="interact_bath_cooldown"]').val(d.interact_bath_cooldown);
                    if (d.interact_kiss_mood_gain !== undefined) $('input[name="interact_kiss_mood_gain"]').val(d.interact_kiss_mood_gain);
                    if (d.interact_kiss_cooldown !== undefined) $('input[name="interact_kiss_cooldown"]').val(d.interact_kiss_cooldown);
                    if (d.interact_stroke_mood_gain !== undefined) $('input[name="interact_stroke_mood_gain"]').val(d.interact_stroke_mood_gain);
                    if (d.interact_lift_mood_gain !== undefined) $('input[name="interact_lift_mood_gain"]').val(d.interact_lift_mood_gain);
                    if (d.interact_lift_fatigue_reduce !== undefined) $('input[name="interact_lift_fatigue_reduce"]').val(d.interact_lift_fatigue_reduce);
                    if (d.interact_lift_cooldown !== undefined) $('input[name="interact_lift_cooldown"]').val(d.interact_lift_cooldown);
                    if (d.mood_sad_threshold !== undefined) $('input[name="mood_sad_threshold"]').val(d.mood_sad_threshold);
                    if (d.cleanliness_dirty_threshold !== undefined) $('input[name="cleanliness_dirty_threshold"]').val(d.cleanliness_dirty_threshold);
                    if (d.fatigue_block_threshold !== undefined) $('input[name="fatigue_block_threshold"]').val(d.fatigue_block_threshold);
                    if (d.mood_low_fragment_penalty !== undefined) $('input[name="mood_low_fragment_penalty"]').val(d.mood_low_fragment_penalty);
                    // 音效设置
                    if (d.sound_enabled !== undefined) {
                        $('input[name="sound_enabled"]').prop('checked', d.sound_enabled == '1' || d.sound_enabled === true);
                    }
                    if (d.sound_correct_url !== undefined) $('input[name="sound_correct_url"]').val(d.sound_correct_url);
                    if (d.sound_wrong_url !== undefined) $('input[name="sound_wrong_url"]').val(d.sound_wrong_url);
                    if (d.sound_timeout_url !== undefined) $('input[name="sound_timeout_url"]').val(d.sound_timeout_url);
                    if (d.sound_pass_url !== undefined) $('input[name="sound_pass_url"]').val(d.sound_pass_url);
                    if (d.sound_milestone_url !== undefined) $('input[name="sound_milestone_url"]').val(d.sound_milestone_url);
                    if (d.sound_upgrade_url !== undefined) $('input[name="sound_upgrade_url"]').val(d.sound_upgrade_url);
                    // 防刷设置
                    if (d.daily_rounds_limit !== undefined) $('input[name="daily_rounds_limit"]').val(d.daily_rounds_limit);
                    if (d.min_seconds_per_question !== undefined) $('input[name="min_seconds_per_question"]').val(d.min_seconds_per_question);

                    form.render();
                }
            }
        });
    }

    loadSettings();

    // 保存设置
    form.on('submit(saveSettings)', function(data) {
        var field = data.field;
        // 处理开关值
        field.sound_enabled = field.sound_enabled || '0';

        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/rabbitmath/api/settings/save',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ settings: field }),
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2, time: 1500 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
