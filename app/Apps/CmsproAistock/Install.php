<?php

namespace App\Apps\CmsproAistock;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AI智能选股应用安装脚本
 */
class Install
{
    /**
     * 安装时执行：运行迁移 + 预置默认平台数据
     */
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultPlatforms();
        $this->seedDefaultKeywords();
    }

    /**
     * 卸载时执行：回滚迁移 + 清理缓存
     */
    public function uninstall(): void
    {
        $this->rollbackMigrations();
        Cache::flush();
    }

    /**
     * 升级时执行：运行增量迁移
     */
    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
    }

    /**
     * 预置默认采集平台
     */
    protected function seedDefaultPlatforms(): void
    {
        $platforms = [
            [
                'name' => '东方财富',
                'code' => 'eastmoney',
                'type' => 1,
                'api_url' => 'https://push2.eastmoney.com/api/qt/ulist.np/get',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://quote.eastmoney.com']),
                'api_params' => json_encode(['fltt' => '2', 'fields' => 'f2,f3,f4,f12,f14']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.diff',
                    'fields' => [
                        'title' => 'f14',
                        'content' => 'f3',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '新浪财经',
                'code' => 'sina_finance',
                'type' => 1,
                'api_url' => 'https://feed.mix.sina.com.cn/api/roll/get',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://finance.sina.com.cn']),
                'api_params' => json_encode(['pageid' => '153', 'lid' => '2516', 'k' => '', 'num' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'result.data',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'intro',
                        'source_url' => 'url',
                        'published_at' => 'ctime',
                    ],
                    'date_format' => 'timestamp',
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '财联社',
                'code' => 'cls_cn',
                'type' => 3,
                'api_url' => 'https://www.cls.cn/nodeapi/updateTelegraphList',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://www.cls.cn/telegraph']),
                'api_params' => json_encode(['app' => 'CailianpressWeb', 'category' => '', 'lastTime' => '']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.roll_data',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'content',
                        'published_at' => 'ctime',
                    ],
                    'date_format' => 'timestamp',
                ]),
                'crawl_interval' => 15,
                'status' => 1,
            ],
            [
                'name' => '微信公众号',
                'code' => 'wechat',
                'type' => 2,
                'api_url' => 'https://weixin.sogou.com/weixin',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0']),
                'api_params' => json_encode(['type' => '2', 'query' => '', 'ie' => 'utf8']),
                'parse_rule' => json_encode([
                    'data_path' => 'items',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 60,
                'status' => 1,
            ],
            [
                'name' => '抖音热搜',
                'code' => 'douyin',
                'type' => 2,
                'api_url' => 'https://www.iesdouyin.com/web/api/v2/hotsearch/billboard/word/',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0']),
                'api_params' => json_encode([]),
                'parse_rule' => json_encode([
                    'data_path' => 'word_list',
                    'fields' => [
                        'title' => 'word',
                        'content' => 'word',
                    ],
                ]),
                'crawl_interval' => 60,
                'status' => 1,
            ],
            // 财经API
            [
                'name' => '同花顺',
                'code' => 'ths',
                'type' => 1,
                'api_url' => 'https://data.10jqka.com.cn/dataapi/limit_up/limit_up_pool',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://data.10jqka.com.cn']),
                'api_params' => json_encode(['page' => '1', 'limit' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'name',
                        'content' => 'reason',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '雪球',
                'code' => 'xueqiu',
                'type' => 1,
                'api_url' => 'https://xueqiu.com/query/v1/symbol_search/status.json',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://xueqiu.com']),
                'api_params' => json_encode(['page' => '1', 'size' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'text',
                        'source_url' => 'target',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '腾讯财经',
                'code' => 'tencent_finance',
                'type' => 1,
                'api_url' => 'https://finance.qq.com/l/stock/list.htm',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://finance.qq.com']),
                'api_params' => json_encode(['num' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.items',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            // 社交媒体
            [
                'name' => '微博热搜',
                'code' => 'weibo',
                'type' => 2,
                'api_url' => 'https://weibo.com/ajax/side/hotSearch',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://weibo.com']),
                'api_params' => json_encode([]),
                'parse_rule' => json_encode([
                    'data_path' => 'data.realtime',
                    'fields' => [
                        'title' => 'word',
                        'content' => 'note',
                    ],
                ]),
                'crawl_interval' => 15,
                'status' => 1,
            ],
            [
                'name' => '小红书',
                'code' => 'xiaohongshu',
                'type' => 2,
                'api_url' => 'https://edith.xiaohongshu.com/api/sns/v1/search/notes',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0']),
                'api_params' => json_encode(['keyword' => '', 'page' => '1', 'page_size' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.items',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'desc',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 60,
                'status' => 1,
            ],
            [
                'name' => '知乎热榜',
                'code' => 'zhihu',
                'type' => 2,
                'api_url' => 'https://www.zhihu.com/api/v3/feed/topstory/hot-lists/total',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.zhihu.com']),
                'api_params' => json_encode(['limit' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data',
                    'fields' => [
                        'title' => 'target.title',
                        'content' => 'target.excerpt',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            // 新闻资讯
            [
                'name' => '证券时报',
                'code' => 'stcn',
                'type' => 3,
                'api_url' => 'https://news.stcn.com/sd/index.html',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://news.stcn.com']),
                'api_params' => json_encode([]),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'content',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 20,
                'status' => 1,
            ],
            [
                'name' => '第一财经',
                'code' => 'yicai',
                'type' => 3,
                'api_url' => 'https://www.yicai.com/api/ajax/getlatest',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://www.yicai.com']),
                'api_params' => json_encode(['page' => '1', 'pagesize' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 20,
                'status' => 1,
            ],
            [
                'name' => '界面新闻',
                'code' => 'jiemian',
                'type' => 3,
                'api_url' => 'https://www.jiemian.com/article/list.html',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://www.jiemian.com']),
                'api_params' => json_encode(['page' => '1']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'news_url',
                    ],
                ]),
                'crawl_interval' => 25,
                'status' => 1,
            ],
            // 其他
            [
                'name' => '股吧',
                'code' => 'guba',
                'type' => 4,
                'api_url' => 'https://guba.eastmoney.com/interface/GetData.aspx',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://guba.eastmoney.com']),
                'api_params' => json_encode(['path' => 'newlist', 'param' => 'ps=50']),
                'parse_rule' => json_encode([
                    'data_path' => 'Data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'content',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '天天基金',
                'code' => 'fundeast',
                'type' => 4,
                'api_url' => 'https://fund.eastmoney.com/FundGuideApi/FundGuideRanking',
                'api_method' => 'GET',
                'api_headers' => json_encode(['Referer' => 'https://fund.eastmoney.com']),
                'api_params' => json_encode(['pageindex' => '1', 'pagesize' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'fundName',
                        'content' => 'fundDesc',
                    ],
                ]),
                'crawl_interval' => 60,
                'status' => 0,
            ],
            // ========== 新增平台 ==========
            // 新闻资讯
            [
                'name' => '百家号',
                'code' => 'baijiahao',
                'type' => 3,
                'api_url' => 'https://baijiahao.baidu.com/builderinner/open/resource/search',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://baijiahao.baidu.com']),
                'api_params' => json_encode(['keyword' => '', 'pn' => '0', 'rn' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'abstract',
                        'source_url' => 'url',
                        'author' => 'source',
                        'published_at' => 'publish_time',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '今日头条',
                'code' => 'toutiao',
                'type' => 3,
                'api_url' => 'https://www.toutiao.com/hot-event/hot-board/',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.toutiao.com']),
                'api_params' => json_encode([]),
                'parse_rule' => json_encode([
                    'data_path' => 'data',
                    'fields' => [
                        'title' => 'Title',
                        'content' => 'Title',
                        'source_url' => 'Url',
                    ],
                ]),
                'crawl_interval' => 15,
                'status' => 1,
            ],
            [
                'name' => '36氪',
                'code' => '36kr',
                'type' => 3,
                'api_url' => 'https://36kr.com/api/search-column/mainsite',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://36kr.com']),
                'api_params' => json_encode(['per_page' => '20', 'page' => '1']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.items',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                        'author' => 'author_name',
                        'published_at' => 'published_at',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '澎湃新闻',
                'code' => 'thepaper',
                'type' => 3,
                'api_url' => 'https://cache.thepaper.cn/contentapi/wwwIndex/rightSidebar',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.thepaper.cn']),
                'api_params' => json_encode([]),
                'parse_rule' => json_encode([
                    'data_path' => 'data.hotNews',
                    'fields' => [
                        'title' => 'name',
                        'content' => 'summary',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 20,
                'status' => 1,
            ],
            [
                'name' => '经济观察报',
                'code' => 'eeo',
                'type' => 3,
                'api_url' => 'https://www.eeo.com.cn/api/article/list',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.eeo.com.cn']),
                'api_params' => json_encode(['page' => '1', 'pagesize' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                        'published_at' => 'publish_time',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '央视财经',
                'code' => 'cctv_finance',
                'type' => 3,
                'api_url' => 'https://jingji.cctv.com/api/data/list',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://jingji.cctv.com']),
                'api_params' => json_encode(['pn' => '0', 'rn' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                        'published_at' => 'pub_date',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '21世纪经济报道',
                'code' => '21jingji',
                'type' => 3,
                'api_url' => 'https://www.21jingji.com/api/content/list',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.21jingji.com']),
                'api_params' => json_encode(['page' => '1', 'pagesize' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'summary',
                        'source_url' => 'url',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            // 社交媒体
            [
                'name' => 'B站热搜',
                'code' => 'bilibili',
                'type' => 2,
                'api_url' => 'https://api.bilibili.com/x/web-interface/search/square',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.bilibili.com']),
                'api_params' => json_encode(['limit' => '50']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.trending.list',
                    'fields' => [
                        'title' => 'keyword',
                        'content' => 'icon',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '快手热搜',
                'code' => 'kuaishou',
                'type' => 2,
                'api_url' => 'https://www.kuaishou.com/graphql',
                'api_method' => 'POST',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.kuaishou.com', 'Content-Type' => 'application/json']),
                'api_params' => json_encode(['operationName' => 'hotSearchQuery', 'variables' => '{}']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.hotSearch.items',
                    'fields' => [
                        'title' => 'searchWord',
                        'content' => 'description',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '百度热搜',
                'code' => 'baidu_hot',
                'type' => 2,
                'api_url' => 'https://top.baidu.com/api/board',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://top.baidu.com']),
                'api_params' => json_encode(['platform' => 'wise', 'tab' => 'realtime']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.cards',
                    'fields' => [
                        'title' => 'query',
                        'content' => 'desc',
                    ],
                ]),
                'crawl_interval' => 15,
                'status' => 1,
            ],
            [
                'name' => '雪球讨论',
                'code' => 'xueqiu_discuss',
                'type' => 2,
                'api_url' => 'https://xueqiu.com/statuses/hot/listV2.json',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://xueqiu.com']),
                'api_params' => json_encode(['since_id' => '-1', 'max_id' => '0', 'size' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'items',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'text',
                        'source_url' => 'target',
                        'author' => 'user.screen_name',
                        'view_count' => 'view_count',
                        'like_count' => 'like_count',
                        'comment_count' => 'reply_count',
                    ],
                ]),
                'crawl_interval' => 20,
                'status' => 1,
            ],
            // 财经社区/论坛
            [
                'name' => '淘股吧',
                'code' => 'taoguba',
                'type' => 4,
                'api_url' => 'https://www.taoguba.com.cn/new/getHotTopic',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.taoguba.com.cn']),
                'api_params' => json_encode(['pageNo' => '1', 'pageSize' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'content',
                        'source_url' => 'url',
                        'author' => 'author',
                        'view_count' => 'readCount',
                        'comment_count' => 'replyCount',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '集思录',
                'code' => 'jisilu',
                'type' => 4,
                'api_url' => 'https://www.jisilu.cn/home/explore/',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.jisilu.cn']),
                'api_params' => json_encode(['page' => '1', 'per_page' => '20', 'category' => 'question']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'title',
                        'content' => 'excerpt',
                        'source_url' => 'url',
                        'author' => 'user_name',
                        'view_count' => 'view_count',
                        'comment_count' => 'answer_count',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '理想论坛',
                'code' => '55188',
                'type' => 4,
                'api_url' => 'https://www.55188.com/api/thread/hot',
                'api_method' => 'GET',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.55188.com']),
                'api_params' => json_encode(['page' => '1', 'pagesize' => '20']),
                'parse_rule' => json_encode([
                    'data_path' => 'data.list',
                    'fields' => [
                        'title' => 'subject',
                        'content' => 'summary',
                        'source_url' => 'url',
                        'author' => 'author',
                        'view_count' => 'views',
                        'comment_count' => 'replies',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 1,
            ],
            [
                'name' => '同花顺问财',
                'code' => 'iwencai',
                'type' => 1,
                'api_url' => 'https://www.iwencai.com/gateway/urp/v7/landing/getDataList',
                'api_method' => 'POST',
                'api_headers' => json_encode(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://www.iwencai.com', 'Content-Type' => 'application/json']),
                'api_params' => json_encode(['query' => '', 'page' => 1, 'perpage' => 20]),
                'parse_rule' => json_encode([
                    'data_path' => 'data.answer.0.txt.0.content.components.0.data.datas',
                    'fields' => [
                        'title' => '股票简称',
                        'content' => '涨跌幅',
                    ],
                ]),
                'crawl_interval' => 30,
                'status' => 0,
            ],
        ];

        foreach ($platforms as $platform) {
            $exists = DB::table('app_cmspro_aistock_platforms')->where('code', $platform['code'])->exists();
            if (!$exists) {
                DB::table('app_cmspro_aistock_platforms')->insert(array_merge($platform, [
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
        }
    }

    /**
     * 预置默认采集关键词
     */
    protected function seedDefaultKeywords(): void
    {
        $keywords = [
            ['keyword' => '新能源汽车', 'category' => '行业'],
            ['keyword' => '芯片', 'category' => '概念'],
            ['keyword' => '人工智能', 'category' => '概念'],
            ['keyword' => '光伏', 'category' => '行业'],
            ['keyword' => '军工', 'category' => '行业'],
            ['keyword' => '医药', 'category' => '行业'],
            ['keyword' => '白酒', 'category' => '行业'],
            ['keyword' => '银行', 'category' => '行业'],
            ['keyword' => '证券', 'category' => '行业'],
            ['keyword' => '半导体', 'category' => '概念'],
            ['keyword' => '锂电池', 'category' => '概念'],
            ['keyword' => '数字经济', 'category' => '概念'],
            ['keyword' => '5G', 'category' => '概念'],
            ['keyword' => '碳中和', 'category' => '概念'],
            ['keyword' => '消费电子', 'category' => '行业'],
            ['keyword' => '机器人', 'category' => '概念'],
            ['keyword' => '低空经济', 'category' => '概念'],
            ['keyword' => '量子计算', 'category' => '概念'],
            ['keyword' => '固态电池', 'category' => '概念'],
            ['keyword' => '数据要素', 'category' => '概念'],
        ];

        foreach ($keywords as $item) {
            $exists = DB::table('app_cmspro_aistock_keywords')
                ->where('keyword', $item['keyword'])
                ->exists();
            if (!$exists) {
                DB::table('app_cmspro_aistock_keywords')->insert(array_merge($item, [
                    'platform_ids' => '',
                    'status' => 1,
                    'create_time' => now(),
                    'update_time' => now(),
                ]));
            }
        }
    }

    /**
     * 运行迁移（兜底机制，确保表一定被创建）
     */
    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('应用迁移执行失败', [
                        'app' => 'cmspro.aistock',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 回滚迁移（兜底机制，确保表一定被清理）
     */
    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('应用迁移回滚失败', [
                        'app' => 'cmspro.aistock',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
