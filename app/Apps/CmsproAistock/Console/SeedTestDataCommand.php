<?php

namespace App\Apps\CmsproAistock\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * 测试数据填充命令
 */
class SeedTestDataCommand extends Command
{
    protected $signature = 'aistock:seed-test';
    protected $description = 'AI选股-填充测试数据';

    public function handle(): int
    {
        $now = now()->format('Y-m-d H:i:s');
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');
        $dayBefore = now()->subDays(2)->format('Y-m-d');

        // 1. 采集任务日志（含各种状态）
        $this->seedCrawlTasks($now);
        $this->info('采集任务日志填充完成');

        // 2. 原始采集数据
        $this->seedRawData($now);
        $this->info('原始采集数据填充完成');

        // 3. 热点排名（含隐藏状态）
        $this->seedHotTopics($now, $today, $yesterday);
        $this->info('热点排名填充完成');

        // 4. 个股池（含已移出、未监控等状态）
        $this->seedStockPool($today, $yesterday);
        $this->info('个股池填充完成');

        // 5. 异动消息（含所有类型、级别、来源、已读/未读）
        $this->seedAlerts($now);
        $this->info('异动消息填充完成');

        // 6. 午盘总结（含草稿和已发布）
        $this->seedDailySummaries($today, $yesterday, $dayBefore);
        $this->info('午盘总结填充完成');

        // 7. AI配置档案
        $this->seedAiProfiles();
        $this->info('AI配置档案填充完成');

        // 8. AI使用日志
        $this->seedAiUsageLogs();
        $this->info('AI使用日志填充完成');

        // 9. 代理管理
        $this->seedProxies($now);
        $this->info('代理管理填充完成');

        // 10. 系统配置
        $this->seedConfig();
        $this->info('系统配置填充完成');

        $this->info('全部测试数据填充完成！');
        return self::SUCCESS;
    }

    /**
     * 采集任务日志 - 覆盖4种状态：待执行/执行中/成功/失败
     */
    protected function seedCrawlTasks(string $now): void
    {
        $platforms = DB::table('app_cmspro_aistock_platforms')->get();
        $keywords = DB::table('app_cmspro_aistock_keywords')->get();

        if ($platforms->isEmpty() || $keywords->isEmpty()) {
            return;
        }

        $tasks = [];

        foreach ($platforms as $p) {
            foreach ($keywords as $ki => $k) {
                // 为每个平台+关键词组合生成不同状态的任务
                $status = $ki % 4; // 0待执行 1执行中 2成功 3失败
                $isSuccess = $status === 2;
                $isFailed = $status === 3;
                $isRunning = $status === 1;

                $task = [
                    'platform_id' => $p->id,
                    'platform_name' => $p->name,
                    'keyword' => $k->keyword,
                    'status' => $status,
                    'request_url' => $p->api_url ?? '',
                    'request_headers' => $p->api_headers ?? null,
                    'request_params' => $p->api_params ?? null,
                    'response_code' => $isFailed ? 500 : ($isSuccess ? 200 : 0),
                    'response_body' => $isSuccess ? json_encode(['code' => 200, 'data' => ['items' => []]]) : null,
                    'data_count' => $isSuccess ? rand(5, 50) : 0,
                    'error_message' => $isFailed ? 'Connection timeout: 请求超时，目标服务器未响应' : null,
                    'started_at' => $isRunning ? null : $now,
                    'finished_at' => ($isSuccess || $isFailed) ? $now : null,
                    'create_time' => $now,
                    'update_time' => $now,
                ];
                $tasks[] = $task;
            }
        }

        // 额外添加一些历史任务（成功和失败混合）
        foreach ($platforms->take(3) as $p) {
            $tasks[] = [
                'platform_id' => $p->id,
                'platform_name' => $p->name,
                'keyword' => '锂电池',
                'status' => 2,
                'request_url' => $p->api_url ?? '',
                'request_headers' => $p->api_headers ?? null,
                'request_params' => json_encode(['keyword' => '锂电池']),
                'response_code' => 200,
                'response_body' => json_encode(['code' => 200, 'data' => ['items' => []]]),
                'data_count' => rand(10, 30),
                'error_message' => null,
                'started_at' => now()->subHours(3)->format('Y-m-d H:i:s'),
                'finished_at' => now()->subHours(3)->addSeconds(rand(5, 30))->format('Y-m-d H:i:s'),
                'create_time' => now()->subHours(3)->format('Y-m-d H:i:s'),
                'update_time' => now()->subHours(3)->format('Y-m-d H:i:s'),
            ];
            $tasks[] = [
                'platform_id' => $p->id,
                'platform_name' => $p->name,
                'keyword' => '机器人',
                'status' => 3,
                'request_url' => $p->api_url ?? '',
                'request_headers' => $p->api_headers ?? null,
                'request_params' => json_encode(['keyword' => '机器人']),
                'response_code' => 403,
                'response_body' => json_encode(['error' => 'Forbidden', 'message' => 'IP被封禁']),
                'data_count' => 0,
                'error_message' => 'HTTP 403 Forbidden: 访问被拒绝，IP可能已被封禁',
                'started_at' => now()->subHours(5)->format('Y-m-d H:i:s'),
                'finished_at' => now()->subHours(5)->addSeconds(2)->format('Y-m-d H:i:s'),
                'create_time' => now()->subHours(5)->format('Y-m-d H:i:s'),
                'update_time' => now()->subHours(5)->format('Y-m-d H:i:s'),
            ];
        }

        DB::table('app_cmspro_aistock_crawl_tasks')->insert($tasks);
    }

    /**
     * 原始采集数据 - 覆盖已分析/未分析、不同平台、不同互动量级
     */
    protected function seedRawData(string $now): void
    {
        $platforms = DB::table('app_cmspro_aistock_platforms')->get();
        $keywords = DB::table('app_cmspro_aistock_keywords')->get();

        if ($platforms->isEmpty() || $keywords->isEmpty()) {
            return;
        }

        $data = [];

        $titles = [
            '新能源汽车销量再创新高，产业链迎来爆发期',
            '芯片短缺缓解，半导体板块强势反弹',
            '人工智能大模型突破，算力需求持续增长',
            '光伏产业技术迭代加速，龙头企业受益',
            '军工板块受政策利好，订单量大幅增长',
            '医药创新药获批上市，行业景气度提升',
            '白酒行业消费升级，高端品牌持续增长',
            '银行净息差企稳，估值修复行情启动',
            '证券行业受益于市场活跃，业绩超预期',
            '半导体国产替代加速，设备厂商订单饱满',
            '锂电池技术突破，能量密度提升30%',
            '数字经济政策密集出台，相关概念股大涨',
            '5G应用场景持续拓展，通信板块走强',
            '碳中和目标推进，环保产业迎来机遇',
            '消费电子新品发布季，供应链企业受益',
            '人形机器人量产在即，核心零部件需求爆发',
            '数据要素市场化加速，数据交易所交易额翻倍',
            '固态电池量产突破，新能源汽车续航翻番',
            '低空经济政策落地，eVTOL适航审批加速',
            '量子计算商业化提速，金融医药率先应用',
        ];

        $authors = ['财经观察家', '市场分析师', '投资达人', '财经博主', '研报速递', '价值投资者', '量化研究员'];

        foreach ($platforms as $p) {
            foreach ($keywords->take(5) as $ki => $k) {
                $title = $titles[array_rand($titles)];
                $viewCount = rand(1000, 500000);
                $likeCount = rand(10, 50000);
                $commentCount = rand(5, 20000);
                $shareCount = rand(0, 10000);
                $engagementRate = $viewCount > 0
                    ? round(($likeCount + $commentCount + $shareCount) / $viewCount, 4)
                    : 0;

                $data[] = [
                    'platform_id' => $p->id,
                    'platform_name' => $p->name,
                    'keyword' => $k->keyword,
                    'title' => $title,
                    'content' => $title . '。据行业分析师表示，该领域未来发展前景广阔，相关上市公司有望持续受益。市场资金持续流入，板块整体表现强势，多只个股涨停。',
                    'source_url' => 'https://example.com/news/' . rand(10000, 99999),
                    'view_count' => $viewCount,
                    'like_count' => $likeCount,
                    'comment_count' => $commentCount,
                    'share_count' => $shareCount,
                    'favorite_count' => rand(0, 8000),
                    'author' => $authors[array_rand($authors)],
                    'author_followers' => rand(1000, 5000000),
                    'is_verified' => rand(0, 1),
                    'engagement_rate' => $engagementRate,
                    'heat_score' => rand(0, 100000),
                    'published_at' => $now,
                    'raw_response' => '{}',
                    'is_analyzed' => $ki < 3 ? 1 : 0, // 部分未分析
                    'crawl_task_id' => 0,
                    'create_time' => $now,
                    'update_time' => $now,
                ];
            }
        }

        DB::table('app_cmspro_aistock_raw_data')->insert($data);
    }

    /**
     * 热点排名 - 覆盖4档热度(>=80/60-80/40-60/<40)、显示/隐藏、多日数据
     */
    protected function seedHotTopics(string $now, string $today, string $yesterday): void
    {
        // 今日热点 - 全部显示
        $todayTopics = [
            ['title' => '新能源汽车产业链全面爆发', 'concept' => '新能源', 'heat_score' => 95, 'stock_codes' => '300750,002594,600104'],
            ['title' => 'AI大模型算力需求激增', 'concept' => '人工智能', 'heat_score' => 92, 'stock_codes' => '002230,688256,300474'],
            ['title' => '半导体国产替代加速推进', 'concept' => '芯片', 'heat_score' => 88, 'stock_codes' => '688981,002371,300661'],
            ['title' => '光伏技术迭代带来新机遇', 'concept' => '光伏', 'heat_score' => 82, 'stock_codes' => '601012,002459,600438'],
            ['title' => '军工订单大幅增长', 'concept' => '军工', 'heat_score' => 78, 'stock_codes' => '600760,002179,300034'],
            ['title' => '医药创新药审批加速', 'concept' => '医药', 'heat_score' => 73, 'stock_codes' => '300760,600276,000538'],
            ['title' => '数字经济政策利好频出', 'concept' => '数字经济', 'heat_score' => 70, 'stock_codes' => '300454,002396,600845'],
            ['title' => '锂电池技术突破性进展', 'concept' => '锂电池', 'heat_score' => 67, 'stock_codes' => '300014,002460,300568'],
            ['title' => '5G应用场景加速落地', 'concept' => '5G', 'heat_score' => 62, 'stock_codes' => '000063,002415,600050'],
            ['title' => '碳中和推动环保产业发展', 'concept' => '碳中和', 'heat_score' => 58, 'stock_codes' => '300137,002573,600008'],
            ['title' => '消费电子新品发布潮来临', 'concept' => '消费电子', 'heat_score' => 55, 'stock_codes' => '002475,300433,601138'],
            ['title' => '白酒行业高端化趋势明显', 'concept' => '白酒', 'heat_score' => 52, 'stock_codes' => '600519,000858,000568'],
            ['title' => '银行板块估值修复启动', 'concept' => '银行', 'heat_score' => 48, 'stock_codes' => '601398,600036,601166'],
            ['title' => '证券行业业绩超预期', 'concept' => '证券', 'heat_score' => 45, 'stock_codes' => '601211,600030,000776'],
            ['title' => '机器人产业迎来发展拐点', 'concept' => '机器人', 'heat_score' => 42, 'stock_codes' => '300124,002747,688169'],
            // 低热度热点
            ['title' => '钢铁行业产能出清进行时', 'concept' => '钢铁', 'heat_score' => 35, 'stock_codes' => '600019,000708,601003'],
            ['title' => '房地产政策边际改善', 'concept' => '房地产', 'heat_score' => 28, 'stock_codes' => '000002,600048,001979'],
            // 隐藏状态的热点
            ['title' => '煤炭板块季节性调整', 'concept' => '煤炭', 'heat_score' => 22, 'stock_codes' => '601088,601898,600188'],
        ];

        $insertData = [];
        $rank = 1;
        foreach ($todayTopics as $i => $topic) {
            $insertData[] = [
                'title' => $topic['title'],
                'concept' => $topic['concept'],
                'heat_score' => $topic['heat_score'],
                'stock_codes' => $topic['stock_codes'],
                'source_count' => rand(10, 50),
                'analysis_result' => $topic['title'] . '。该概念方向近期受到市场高度关注，多只相关个股表现活跃，资金持续流入，建议重点关注龙头标的。',
                'analysis_date' => $today,
                'rank' => $rank++,
                'status' => $i >= 17 ? 0 : 1, // 最后1条隐藏
                'create_time' => $now,
                'update_time' => $now,
            ];
        }

        // 昨日热点 - 部分显示部分隐藏
        $yesterdayTopics = [
            ['title' => '新能源车渗透率突破40%', 'concept' => '新能源', 'heat_score' => 90, 'stock_codes' => '300750,002594'],
            ['title' => 'AI应用商业化加速', 'concept' => '人工智能', 'heat_score' => 85, 'stock_codes' => '002230,688256'],
            ['title' => '半导体设备订单超预期', 'concept' => '芯片', 'heat_score' => 80, 'stock_codes' => '688981,002371'],
            ['title' => '光伏装机量再创新高', 'concept' => '光伏', 'heat_score' => 72, 'stock_codes' => '601012,002459'],
            ['title' => '军工板块逆势走强', 'concept' => '军工', 'heat_score' => 65, 'stock_codes' => '600760,002179'],
            ['title' => '医药集采影响逐步消化', 'concept' => '医药', 'heat_score' => 50, 'stock_codes' => '300760,600276'],
        ];

        foreach ($yesterdayTopics as $i => $topic) {
            $insertData[] = [
                'title' => $topic['title'],
                'concept' => $topic['concept'],
                'heat_score' => $topic['heat_score'],
                'stock_codes' => $topic['stock_codes'],
                'source_count' => rand(8, 40),
                'analysis_result' => $topic['title'] . '。该概念方向近期受到市场关注，相关个股表现活跃。',
                'analysis_date' => $yesterday,
                'rank' => $i + 1,
                'status' => $i < 4 ? 1 : 0, // 后2条隐藏
                'create_time' => now()->subDay()->format('Y-m-d H:i:s'),
                'update_time' => now()->subDay()->format('Y-m-d H:i:s'),
            ];
        }

        DB::table('app_cmspro_aistock_hot_topics')->insert($insertData);
    }

    /**
     * 个股池 - 覆盖AI/手动来源、在池/移出、监控/未监控
     */
    protected function seedStockPool(string $today, string $yesterday): void
    {
        $stocks = [
            // AI筛选 + 在池 + 监控中
            ['code' => '300750', 'name' => '宁德时代', 'concept' => '新能源', 'score' => 95, 'reason' => '全球动力电池龙头，市占率持续提升，技术壁垒深厚'],
            ['code' => '002594', 'name' => '比亚迪', 'concept' => '新能源', 'score' => 92, 'reason' => '新能源汽车销量领先，垂直整合优势明显'],
            ['code' => '002230', 'name' => '科大讯飞', 'concept' => '人工智能', 'score' => 90, 'reason' => 'AI大模型技术领先，教育医疗场景落地加速'],
            ['code' => '688256', 'name' => '寒武纪', 'concept' => '人工智能', 'score' => 87, 'reason' => 'AI芯片国产替代核心标的，算力需求增长受益'],
            ['code' => '688981', 'name' => '中芯国际', 'concept' => '芯片', 'score' => 85, 'reason' => '晶圆代工国产化龙头，产能持续扩张'],
            ['code' => '002371', 'name' => '北方华创', 'concept' => '芯片', 'score' => 83, 'reason' => '半导体设备龙头，订单饱满业绩确定性高'],
            ['code' => '601012', 'name' => '隆基绿能', 'concept' => '光伏', 'score' => 80, 'reason' => '光伏组件龙头，BC电池技术领先'],
            ['code' => '600760', 'name' => '中航沈飞', 'concept' => '军工', 'score' => 78, 'reason' => '歼击机总装龙头，军品订单持续增长'],
            ['code' => '300760', 'name' => '迈瑞医疗', 'concept' => '医药', 'score' => 75, 'reason' => '医疗器械龙头，海外市场拓展顺利'],
            ['code' => '300454', 'name' => '深信服', 'concept' => '数字经济', 'score' => 72, 'reason' => '云计算与网络安全双轮驱动'],
            ['code' => '300014', 'name' => '亿纬锂能', 'concept' => '锂电池', 'score' => 70, 'reason' => '动力储能双布局，产能释放业绩高增'],
            ['code' => '000063', 'name' => '中兴通讯', 'concept' => '5G', 'score' => 68, 'reason' => '5G设备龙头，算力基础设施受益'],
            // AI筛选 + 在池 + 未监控
            ['code' => '600519', 'name' => '贵州茅台', 'concept' => '白酒', 'score' => 65, 'reason' => '高端白酒绝对龙头，品牌护城河深厚'],
            ['code' => '601398', 'name' => '工商银行', 'concept' => '银行', 'score' => 60, 'reason' => '国有大行估值低，股息率高'],
            // 手动添加 + 在池 + 监控中
            ['code' => '601211', 'name' => '国泰君安', 'concept' => '证券', 'score' => 58, 'reason' => '头部券商，市场活跃度提升受益'],
            ['code' => '300124', 'name' => '汇川技术', 'concept' => '机器人', 'score' => 55, 'reason' => '工业机器人核心零部件龙头'],
            // 手动添加 + 在池 + 未监控
            ['code' => '600104', 'name' => '上汽集团', 'concept' => '新能源', 'score' => 52, 'reason' => '传统车企转型，新能源车型密集推出'],
            ['code' => '300474', 'name' => '景嘉微', 'concept' => '人工智能', 'score' => 50, 'reason' => 'GPU国产替代先锋，军品业务稳定'],
            // 手动添加 + 在池 + 监控中
            ['code' => '002475', 'name' => '立讯精密', 'concept' => '消费电子', 'score' => 48, 'reason' => '苹果产业链核心供应商，MR产品受益'],
            ['code' => '300137', 'name' => '先河环保', 'concept' => '碳中和', 'score' => 45, 'reason' => '环境监测龙头，碳交易市场受益'],
        ];

        $insertData = [];
        foreach ($stocks as $i => $stock) {
            $isMonitoring = !in_array($i, [12, 13, 16]); // 部分未监控
            $source = $i < 12 ? 'ai' : 'manual';

            $insertData[] = [
                'stock_code' => $stock['code'],
                'stock_name' => $stock['name'],
                'concept' => $stock['concept'],
                'heat_score' => $stock['score'],
                'source' => $source,
                'ai_reason' => $stock['reason'],
                'is_monitoring' => $isMonitoring ? 1 : 0,
                'status' => 1,
                'in_pool_date' => $today,
                'out_pool_date' => null,
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ];
        }

        // 已移出个股池的记录
        $removedStocks = [
            ['code' => '601012', 'name' => '隆基绿能', 'concept' => '光伏', 'score' => 35, 'reason' => '光伏产能过剩，短期承压'],
            ['code' => '000568', 'name' => '泸州老窖', 'concept' => '白酒', 'score' => 30, 'reason' => '白酒板块调整，短期观望'],
            ['code' => '600008', 'name' => '首创环保', 'concept' => '碳中和', 'score' => 25, 'reason' => '概念热度下降，移出关注'],
        ];

        foreach ($removedStocks as $stock) {
            $insertData[] = [
                'stock_code' => $stock['code'],
                'stock_name' => $stock['name'],
                'concept' => $stock['concept'],
                'heat_score' => $stock['score'],
                'source' => 'ai',
                'ai_reason' => $stock['reason'],
                'is_monitoring' => 0,
                'status' => 0, // 已移出
                'in_pool_date' => $yesterday,
                'out_pool_date' => $today,
                'create_time' => now()->subDay()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ];
        }

        DB::table('app_cmspro_aistock_stock_pool')->insert($insertData);
    }

    /**
     * 异动消息 - 覆盖6种类型、3种级别、3种来源、已读/未读
     */
    protected function seedAlerts(string $now): void
    {
        $alerts = [
            // 大涨 - alert_type=1
            ['code' => '300750', 'name' => '宁德时代', 'type' => 1, 'level' => 3, 'source' => 'system', 'title' => '宁德时代 大涨 6.82%', 'content' => '股票 宁德时代(300750) 当前涨幅 6.82%，超过阈值 5.00%，成交量显著放大，主力资金持续流入'],
            ['code' => '600760', 'name' => '中航沈飞', 'type' => 1, 'level' => 2, 'source' => 'system', 'title' => '中航沈飞 大涨 5.23%', 'content' => '军工板块整体走强，中航沈飞涨幅领先，军品订单增长预期升温'],
            ['code' => '300014', 'name' => '亿纬锂能', 'type' => 1, 'level' => 1, 'source' => 'system', 'title' => '亿纬锂能 大涨 4.56%', 'content' => '锂电池板块受技术突破消息刺激，亿纬锂能涨幅居前，储能业务增长预期提升'],

            // 大跌 - alert_type=2
            ['code' => '601012', 'name' => '隆基绿能', 'type' => 2, 'level' => 3, 'source' => 'system', 'title' => '隆基绿能 大跌 5.12%', 'content' => '光伏板块调整，隆基绿能跌幅较大，可能与行业产能过剩担忧有关，注意风险'],
            ['code' => '600104', 'name' => '上汽集团', 'type' => 2, 'level' => 1, 'source' => 'system', 'title' => '上汽集团 大跌 3.28%', 'content' => '汽车板块整体回调，上汽集团跌幅居前，传统燃油车销量下滑拖累业绩'],

            // 放量 - alert_type=3
            ['code' => '688981', 'name' => '中芯国际', 'type' => 3, 'level' => 2, 'source' => 'system', 'title' => '中芯国际 放量异动', 'content' => '中芯国际成交量较昨日放大2.5倍，资金明显流入，可能与国产替代政策利好有关'],
            ['code' => '002371', 'name' => '北方华创', 'type' => 3, 'level' => 1, 'source' => 'system', 'title' => '北方华创 放量异动', 'content' => '北方华创成交量较昨日放大1.8倍，半导体设备板块资金关注度提升'],

            // 利好 - alert_type=4
            ['code' => '002230', 'name' => '科大讯飞', 'type' => 4, 'level' => 2, 'source' => 'admin', 'title' => '科大讯飞 AI大模型利好消息', 'content' => '科大讯飞星火大模型V4.0发布，多项能力超越GPT-4，教育医疗场景加速落地，市场预期向好'],
            ['code' => '300124', 'name' => '汇川技术', 'type' => 4, 'level' => 1, 'source' => 'admin', 'title' => '汇川技术 机器人概念利好', 'content' => '人形机器人产业政策支持力度加大，汇川技术作为核心零部件供应商受益'],
            ['code' => '300760', 'name' => '迈瑞医疗', 'type' => 4, 'level' => 1, 'source' => 'admin', 'title' => '迈瑞医疗 创新器械获批', 'content' => '迈瑞医疗高端超声产品获NMPA批准，海外市场拓展再添利器'],

            // 利空 - alert_type=5
            ['code' => '600519', 'name' => '贵州茅台', 'type' => 5, 'level' => 2, 'source' => 'system', 'title' => '贵州茅台 消费降级担忧', 'content' => '市场对高端白酒消费降级担忧升温，茅台批价小幅回落，短期情绪承压'],
            ['code' => '601398', 'name' => '工商银行', 'type' => 5, 'level' => 1, 'source' => 'system', 'title' => '工商银行 净息差收窄', 'content' => 'LPR下调预期增强，银行净息差可能进一步收窄，关注后续政策对冲力度'],

            // 概念异动 - alert_type=6
            ['code' => '002594', 'name' => '比亚迪', 'type' => 6, 'level' => 1, 'source' => 'system', 'title' => '比亚迪 新能源概念异动', 'content' => '新能源概念整体活跃，比亚迪作为龙头标的受资金关注，板块联动效应明显'],
            ['code' => '688256', 'name' => '寒武纪', 'type' => 6, 'level' => 2, 'source' => 'user', 'title' => '寒武纪 AI芯片概念异动', 'content' => 'AI芯片概念板块整体拉升，寒武纪涨幅领先，算力国产替代逻辑强化'],
            ['code' => '300454', 'name' => '深信服', 'type' => 6, 'level' => 1, 'source' => 'user', 'title' => '深信服 数字经济概念异动', 'content' => '数字经济政策利好频出，深信服作为网络安全+云计算双龙头受益明显'],
        ];

        $insertData = [];
        foreach ($alerts as $i => $alert) {
            $insertData[] = [
                'user_id' => $alert['source'] === 'user' ? 1 : 0,
                'source' => $alert['source'],
                'stock_code' => $alert['code'],
                'stock_name' => $alert['name'],
                'alert_type' => $alert['type'],
                'title' => $alert['title'],
                'content' => $alert['content'],
                'alert_level' => $alert['level'],
                'is_read' => $i < 5 ? 0 : 1, // 前5条未读
                'alert_time' => now()->subMinutes(rand(1, 360))->format('Y-m-d H:i:s'),
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ];
        }

        DB::table('app_cmspro_aistock_alerts')->insert($insertData);
    }

    /**
     * 午盘总结 - 覆盖草稿/已发布、多日数据
     */
    protected function seedDailySummaries(string $today, string $yesterday, string $dayBefore): void
    {
        DB::table('app_cmspro_aistock_daily_summaries')->insert([
            // 今日 - 已发布
            [
                'summary_date' => $today,
                'market_direction' => '震荡上行',
                'ai_analysis' => "今日A股市场整体呈现震荡上行态势，三大指数集体收涨。盘面上，新能源汽车、人工智能、半导体三大主线轮动活跃，资金持续流入科技成长方向。\n\n热点方面：新能源产业链受销量数据超预期刺激全面爆发，宁德时代、比亚迪等龙头涨幅明显；AI大模型概念持续发酵，算力需求增长预期推动相关标的走强；半导体国产替代加速推进，设备材料端表现亮眼。\n\n资金面：北向资金净流入超50亿元，主力资金集中流入科技成长板块，传统蓝筹板块资金流出。两市成交额突破1.2万亿元，市场活跃度提升。\n\n风险提示：部分热门板块短期涨幅较大，需警惕获利回吐压力；光伏板块受产能过剩担忧影响出现调整。",
                'human_comment' => '今日市场情绪偏暖，科技主线明确。建议关注AI算力和半导体设备两条主线，新能源需等待回调后再介入。光伏短期承压，但长期逻辑不变。',
                'hot_concepts' => '新能源,人工智能,芯片,锂电池,军工,数字经济,5G,机器人',
                'risk_warning' => "1. 部分热门板块短期涨幅过大，存在回调风险\n2. 光伏行业产能过剩担忧加剧\n3. 外围市场波动可能影响A股情绪\n4. 注意控制仓位，避免追高",
                'status' => 1,
                'author_id' => 1,
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ],
            // 今日 - 草稿
            [
                'summary_date' => $today,
                'market_direction' => '冲高回落',
                'ai_analysis' => "午后市场冲高回落，早盘强势的科技板块涨幅收窄，部分资金获利了结。新能源板块分化加剧，龙头股依然坚挺但跟风股回落明显。\n\n午后异动：光伏板块尾盘跳水，隆基绿能跌幅扩大；军工板块午后逆势拉升，中航沈飞封板。",
                'human_comment' => null,
                'hot_concepts' => '新能源,军工,芯片,锂电池',
                'risk_warning' => "1. 午后冲高回落，短线资金分歧加大\n2. 光伏板块调整风险需警惕",
                'status' => 0, // 草稿
                'author_id' => 1,
                'create_time' => now()->addHours(2)->format('Y-m-d H:i:s'),
                'update_time' => now()->addHours(2)->format('Y-m-d H:i:s'),
            ],
            // 昨日 - 已发布
            [
                'summary_date' => $yesterday,
                'market_direction' => '弱势调整',
                'ai_analysis' => "昨日A股市场呈现弱势调整格局，三大指数小幅收跌。盘面热点散乱，缺乏明确主线，成交量有所萎缩。\n\n板块方面：医药板块受创新药审批利好刺激逆势走强；白酒板块消费升级逻辑延续但涨幅收窄；银行板块估值修复行情暂歇；军工板块受订单预期支撑表现抗跌。\n\n资金面：北向资金小幅净流出，主力资金观望情绪浓厚，等待新的催化因素出现。",
                'human_comment' => '市场处于蓄势阶段，等待新主线确立。建议保持耐心，关注政策面变化。',
                'hot_concepts' => '医药,白酒,银行,军工,碳中和',
                'risk_warning' => "1. 市场成交量萎缩，短期方向不明\n2. 热点持续性较差，追涨风险较大",
                'status' => 1,
                'author_id' => 1,
                'create_time' => now()->subDay()->format('Y-m-d H:i:s'),
                'update_time' => now()->subDay()->format('Y-m-d H:i:s'),
            ],
            // 前日 - 已发布
            [
                'summary_date' => $dayBefore,
                'market_direction' => '强势反弹',
                'ai_analysis' => "前日A股市场强势反弹，三大指数均涨超1%。科技板块全面爆发，人工智能、半导体、新能源车三大方向领涨。\n\n盘面亮点：AI大模型概念掀起涨停潮，科大讯飞、寒武纪等多股涨停；半导体设备板块受国产替代加速消息刺激大涨；新能源车产业链受销量数据利好全线走强。\n\n资金面：北向资金大幅净流入超80亿元，创近期新高，主力资金积极做多科技成长方向。",
                'human_comment' => '反弹力度超预期，科技主线确立。可适当加仓AI和半导体方向，但需注意仓位管理。',
                'hot_concepts' => '人工智能,芯片,新能源,锂电池,数字经济',
                'risk_warning' => "1. 反弹后可能面临获利回吐\n2. 关注上方压力位突破情况\n3. 控制仓位，分批布局",
                'status' => 1,
                'author_id' => 1,
                'create_time' => now()->subDays(2)->format('Y-m-d H:i:s'),
                'update_time' => now()->subDays(2)->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * AI配置档案 - 覆盖多服务商、启用/禁用、激活状态
     */
    protected function seedAiProfiles(): void
    {
        $profiles = [
            [
                'name' => 'DeepSeek默认',
                'provider' => 'deepseek',
                'base_url' => 'https://api.deepseek.com/v1',
                'api_key' => 'sk-test-deepseek-xxxxxxxxxxxx',
                'model' => 'deepseek-chat',
                'temperature' => 0.70,
                'is_active' => 1, // 当前激活
                'status' => 1,
            ],
            [
                'name' => '通义千问',
                'provider' => 'qwen',
                'base_url' => 'https://dashscope.aliyuncs.com/compatible-mode/v1',
                'api_key' => 'sk-test-qwen-xxxxxxxxxxxx',
                'model' => 'qwen-plus',
                'temperature' => 0.80,
                'is_active' => 0,
                'status' => 1, // 启用但未激活
            ],
            [
                'name' => 'OpenAI GPT-4o',
                'provider' => 'openai',
                'base_url' => 'https://api.openai.com/v1',
                'api_key' => 'sk-test-openai-xxxxxxxxxxxx',
                'model' => 'gpt-4o',
                'temperature' => 0.60,
                'is_active' => 0,
                'status' => 0, // 禁用
            ],
        ];

        $now = now()->format('Y-m-d H:i:s');
        foreach ($profiles as $profile) {
            DB::table('app_cmspro_aistock_ai_profiles')->updateOrInsert(
                ['name' => $profile['name']],
                array_merge($profile, [
                    'create_time' => $now,
                    'update_time' => $now,
                ])
            );
        }
    }

    /**
     * AI使用日志 - 覆盖成功/失败、多模型、多日趋势
     */
    protected function seedAiUsageLogs(): void
    {
        $logs = [];
        $models = ['deepseek-chat', 'qwen-plus', 'gpt-4o'];

        // 生成近7天的使用日志
        for ($day = 6; $day >= 0; $day--) {
            $dayDate = now()->subDays($day);
            // 每天生成5-15条记录
            $dailyCount = rand(5, 15);

            for ($j = 0; $j < $dailyCount; $j++) {
                $isSuccess = rand(1, 10) > 2; // 80%成功率
                $model = $models[array_rand($models)];
                $promptTokens = $isSuccess ? rand(500, 3000) : rand(100, 500);
                $completionTokens = $isSuccess ? rand(200, 2000) : 0;

                $logs[] = [
                    'model' => $model,
                    'success' => $isSuccess ? 1 : 0,
                    'status_code' => $isSuccess ? 200 : [429, 500, 502, 503][rand(0, 3)],
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'total_tokens' => $promptTokens + $completionTokens,
                    'error' => $isSuccess ? null : ['Rate limit exceeded', 'Internal server error', 'Bad gateway', 'Service unavailable'][rand(0, 3)],
                    'create_time' => $dayDate->copy()->addHours(rand(8, 22))->addMinutes(rand(0, 59))->addSeconds(rand(0, 59))->format('Y-m-d H:i:s'),
                ];
            }
        }

        // 批量插入，每次500条
        foreach (array_chunk($logs, 500) as $chunk) {
            DB::table('app_cmspro_aistock_ai_usage_logs')->insert($chunk);
        }
    }

    /**
     * 代理管理 - 覆盖4种类型、启用/禁用、可用/不可用
     */
    protected function seedProxies(string $now): void
    {
        $proxies = [
            // HTTP代理 - 启用 + 可用
            ['name' => '国内HTTP代理-1', 'type' => 1, 'host' => '192.168.1.100', 'port' => 8080, 'username' => 'proxy_user', 'password' => 'proxy_pass', 'status' => 1, 'is_alive' => 1, 'success_count' => 156, 'total_count' => 180, 'avg_response_ms' => 230, 'last_checked_at' => $now, 'last_used_at' => $now, 'sort' => 1, 'remark' => '主力代理，稳定性好'],
            // HTTPS代理 - 启用 + 可用
            ['name' => '海外HTTPS代理-1', 'type' => 2, 'host' => '10.0.0.50', 'port' => 443, 'username' => 'https_user', 'password' => 'https_pass', 'status' => 1, 'is_alive' => 1, 'success_count' => 89, 'total_count' => 100, 'avg_response_ms' => 580, 'last_checked_at' => $now, 'last_used_at' => $now, 'sort' => 2, 'remark' => '海外采集专用'],
            // SOCKS5代理 - 启用 + 可用
            ['name' => 'SOCKS5代理-1', 'type' => 3, 'host' => '172.16.0.10', 'port' => 1080, 'username' => '', 'password' => '', 'status' => 1, 'is_alive' => 1, 'success_count' => 45, 'total_count' => 50, 'avg_response_ms' => 350, 'last_checked_at' => $now, 'last_used_at' => now()->subHours(2)->format('Y-m-d H:i:s'), 'sort' => 3, 'remark' => '无需认证'],
            // SOCKS4代理 - 启用 + 不可用
            ['name' => 'SOCKS4代理-1', 'type' => 4, 'host' => '192.168.2.200', 'port' => 1080, 'username' => '', 'password' => '', 'status' => 1, 'is_alive' => 0, 'fail_count' => 5, 'success_count' => 12, 'total_count' => 30, 'avg_response_ms' => 0, 'last_checked_at' => now()->subHours(1)->format('Y-m-d H:i:s'), 'last_used_at' => now()->subDays(1)->format('Y-m-d H:i:s'), 'sort' => 4, 'remark' => '连接超时，待排查'],
            // HTTP代理 - 启用 + 不可用
            ['name' => '国内HTTP代理-2', 'type' => 1, 'host' => '192.168.1.101', 'port' => 8888, 'username' => '', 'password' => '', 'status' => 1, 'is_alive' => 0, 'fail_count' => 8, 'success_count' => 3, 'total_count' => 20, 'avg_response_ms' => 0, 'last_checked_at' => now()->subMinutes(30)->format('Y-m-d H:i:s'), 'last_used_at' => now()->subDays(2)->format('Y-m-d H:i:s'), 'sort' => 5, 'remark' => '频繁超时'],
            // HTTPS代理 - 禁用
            ['name' => '海外HTTPS代理-2', 'type' => 2, 'host' => '10.0.0.51', 'port' => 8443, 'username' => 'admin', 'password' => 'admin123', 'status' => 0, 'is_alive' => 0, 'fail_count' => 15, 'success_count' => 0, 'total_count' => 15, 'avg_response_ms' => 0, 'last_checked_at' => now()->subDays(5)->format('Y-m-d H:i:s'), 'last_used_at' => null, 'sort' => 6, 'remark' => '已过期，待续费'],
        ];

        foreach ($proxies as $proxy) {
            DB::table('app_cmspro_aistock_proxies')->insert(array_merge($proxy, [
                'create_time' => now()->format('Y-m-d H:i:s'),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]));
        }
    }

    /**
     * 系统配置
     */
    protected function seedConfig(): void
    {
        // AI设置组(group_id=52) 和 采集设置组(group_id=53)
        $configs = [
            ['group_id' => 52, 'name' => 'AI服务商', 'code' => 'app_cmspro_aistock_ai_provider', 'value' => 'deepseek', 'type' => 'text', 'sort' => 0],
            ['group_id' => 52, 'name' => 'AI接口地址', 'code' => 'app_cmspro_aistock_ai_base_url', 'value' => 'https://api.deepseek.com/v1', 'type' => 'text', 'sort' => 1],
            ['group_id' => 52, 'name' => 'AI密钥', 'code' => 'app_cmspro_aistock_ai_api_key', 'value' => '', 'type' => 'text', 'sort' => 2],
            ['group_id' => 52, 'name' => 'AI模型', 'code' => 'app_cmspro_aistock_ai_model', 'value' => 'deepseek-chat', 'type' => 'text', 'sort' => 3],
            ['group_id' => 52, 'name' => 'AI温度', 'code' => 'app_cmspro_aistock_ai_temperature', 'value' => '0.7', 'type' => 'text', 'sort' => 4],
            ['group_id' => 53, 'name' => '个股池最大数量', 'code' => 'app_cmspro_aistock_pool_max_size', 'value' => '100', 'type' => 'text', 'sort' => 0],
            ['group_id' => 53, 'name' => '异动监控开关', 'code' => 'app_cmspro_aistock_alert_monitor_enabled', 'value' => '1', 'type' => 'text', 'sort' => 1],
            ['group_id' => 53, 'name' => '数据保留天数', 'code' => 'app_cmspro_aistock_data_retention_days', 'value' => '30', 'type' => 'text', 'sort' => 2],
            ['group_id' => 53, 'name' => '自动发布总结', 'code' => 'app_cmspro_aistock_auto_publish_summary', 'value' => '0', 'type' => 'text', 'sort' => 3],
        ];

        foreach ($configs as $config) {
            DB::table('config_items')->updateOrInsert(
                ['code' => $config['code']],
                [
                    'group_id' => $config['group_id'],
                    'name' => $config['name'],
                    'value' => $config['value'],
                    'type' => $config['type'],
                    'sort' => $config['sort'],
                    'update_time' => now()->format('Y-m-d H:i:s'),
                ]
            );
        }
    }
}
