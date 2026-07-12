<?php

/**
 * AI智能选股应用配置
 */

return [

    // AI 服务配置
    'ai' => [
        // 各服务商默认配置
        'providers' => [
            'deepseek' => [
                'base_url' => 'https://api.deepseek.com/v1',
                'model' => 'deepseek-chat',
            ],
            'openai' => [
                'base_url' => 'https://api.openai.com/v1',
                'model' => 'gpt-4o',
            ],
            'qwen' => [
                'base_url' => 'https://dashscope.aliyuncs.com/compatible-mode/v1',
                'model' => 'qwen-plus',
            ],
        ],
        // 请求超时时间（秒）
        'timeout' => 60,
        // 单次分析最大数据条数
        'max_batch_size' => 50,
    ],

    // 采集配置
    'crawl' => [
        // HTTP 请求超时时间（秒）
        'timeout' => 30,
        // 单次采集最大数据条数
        'max_items_per_crawl' => 100,
        // 默认采集频率（分钟），当平台未配置时使用
        'default_interval' => 30,
        // User-Agent
        'user_agent' => 'CmsPro-AIStock/1.0',
    ],

    // 交易时间配置
    'trading' => [
        // 交易时段
        'sessions' => [
            ['start' => '09:25', 'end' => '11:35'],
            ['start' => '12:55', 'end' => '15:05'],
        ],
        // 工作日（1-7，周一到周日）
        'workdays' => [1, 2, 3, 4, 5],
    ],

    // 异动监控配置
    'alert' => [
        // 涨跌幅阈值（%）
        'price_change_threshold' => 5,
        // 放量倍数阈值
        'volume_ratio_threshold' => 2,
    ],

    // 数据清理配置
    'cleanup' => [
        // 清理任务执行时间
        'cleanup_time' => '03:00',
        // 采集任务日志保留天数
        'task_log_retention_days' => 7,
    ],

];
