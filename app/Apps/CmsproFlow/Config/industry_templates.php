<?php

/**
 * 行业版 Agent 模板数据
 *
 * 作为「卖系统」行业版 SKU 的预置工作流模板，供 Install.php 全新安装
 * 与 upgrade 升级脚本共享，避免同一份数据在多处重复维护。
 *
 * 每个模板结构与 app_cmspro_flow_templates 表字段一致，
 * flow_definition / params_schema / trigger_type 均为 JSON 字符串。
 *
 * @param string $now 统一的时间戳（Y-m-d H:i:s）
 * @return array<int, array<string, mixed>>
 */

return static function (string $now): array {
    return [
        // ────────────────────────────────
        //  论坛运营：定时抓取热帖 → AI 生成运营摘要 → 通知
        // ────────────────────────────────
        [
            'name' => '论坛运营·热帖日报',
            'alias' => 'industry_forum_daily',
            'category' => 'cron',
            'description' => '每天定时抓取论坛热帖，用 AI 生成运营日报并推送通知',
            'icon' => 'fa fa-comments',
            'sort' => 20,
            'trigger_type' => json_encode(['type' => 'cron', 'cron' => '0 8 * * *']),
            'prompt_hint' => '每天早上8点抓取论坛热帖生成运营日报并通知我',
            'flow_definition' => json_encode([
                'nodes' => [
                    ['idx' => 1, 'type' => 'start', 'name' => '开始', 'params' => []],
                    ['idx' => 2, 'type' => 'api', 'name' => '抓取热帖', 'params' => ['url' => '{forum_api}', 'method' => 'GET', 'params' => '']],
                    ['idx' => 3, 'type' => 'ai', 'name' => 'AI 生成日报', 'params' => ['model' => 'deepseek-chat', 'system_prompt' => '你是论坛运营助手，请根据以下热帖数据，提炼今日热点话题、用户情绪与运营建议，生成一份简洁的运营日报。', 'user_message' => '']],
                    ['idx' => 4, 'type' => 'http', 'name' => '推送通知', 'params' => ['url' => '{notify_webhook}', 'method' => 'POST', 'headers' => '', 'body' => '']],
                    ['idx' => 5, 'type' => 'end', 'name' => '结束', 'params' => []],
                ],
                'edges' => [
                    ['from' => 1, 'to' => 2, 'label' => '开始'],
                    ['from' => 2, 'to' => 3, 'label' => '热帖数据'],
                    ['from' => 3, 'to' => 4, 'label' => '运营日报'],
                    ['from' => 4, 'to' => 5, 'label' => '推送完成'],
                ],
            ]),
            'params_schema' => json_encode([
                ['name' => 'forum_api', 'label' => '论坛热帖接口', 'type' => 'text', 'required' => true, 'target' => 'url'],
                ['name' => 'notify_webhook', 'label' => '通知 Webhook 地址', 'type' => 'text', 'required' => false, 'target' => 'url'],
            ]),
            'status' => 1,
            'create_time' => $now,
            'update_time' => $now,
        ],

        // ────────────────────────────────
        //  电商监控：定时查询商品价格/库存 → AI 判断异常 → 报警
        // ────────────────────────────────
        [
            'name' => '电商监控·价格库存告警',
            'alias' => 'industry_ecom_monitor',
            'category' => 'cron',
            'description' => '定时监控商品价格与库存，AI 判断异常波动后自动报警',
            'icon' => 'fa fa-line-chart',
            'sort' => 21,
            'trigger_type' => json_encode(['type' => 'cron', 'cron' => '0 */2 * * *']),
            'prompt_hint' => '每两小时监控商品价格和库存，异常时报警',
            'flow_definition' => json_encode([
                'nodes' => [
                    ['idx' => 1, 'type' => 'start', 'name' => '开始', 'params' => []],
                    ['idx' => 2, 'type' => 'api', 'name' => '查询商品数据', 'params' => ['url' => '{product_api}', 'method' => 'GET', 'params' => '']],
                    ['idx' => 3, 'type' => 'ai', 'name' => 'AI 判断异常', 'params' => ['model' => 'deepseek-chat', 'system_prompt' => '你是电商监控助手，请分析以下商品的价格与库存数据，判断是否存在价格异常波动或库存告急，若有请给出告警说明，否则回复"正常"。', 'user_message' => '']],
                    ['idx' => 4, 'type' => 'relay', 'name' => '是否异常', 'params' => ['condition' => '异常']],
                    ['idx' => 5, 'type' => 'http', 'name' => '发送告警', 'params' => ['url' => '{alert_webhook}', 'method' => 'POST', 'headers' => '', 'body' => '']],
                    ['idx' => 6, 'type' => 'end', 'name' => '结束', 'params' => []],
                ],
                'edges' => [
                    ['from' => 1, 'to' => 2, 'label' => '开始'],
                    ['from' => 2, 'to' => 3, 'label' => '商品数据'],
                    ['from' => 3, 'to' => 4, 'label' => '分析结论'],
                    ['from' => 4, 'to' => 5, 'label' => '异常'],
                    ['from' => 5, 'to' => 6, 'label' => '告警完成'],
                ],
            ]),
            'params_schema' => json_encode([
                ['name' => 'product_api', 'label' => '商品数据接口', 'type' => 'text', 'required' => true, 'target' => 'url'],
                ['name' => 'alert_webhook', 'label' => '告警 Webhook 地址', 'type' => 'text', 'required' => false, 'target' => 'url'],
            ]),
            'status' => 1,
            'create_time' => $now,
            'update_time' => $now,
        ],

        // ────────────────────────────────
        //  智能客服：Webhook 接收咨询 → AI 应答 → 回写
        // ────────────────────────────────
        [
            'name' => '智能客服·自动应答',
            'alias' => 'industry_customer_service',
            'category' => 'webhook',
            'description' => '通过 Webhook 接收用户咨询，AI 自动生成回复并回写',
            'icon' => 'fa fa-headphones',
            'sort' => 22,
            'trigger_type' => json_encode(['type' => 'webhook']),
            'prompt_hint' => '接收用户咨询消息，用 AI 自动回复',
            'flow_definition' => json_encode([
                'nodes' => [
                    ['idx' => 1, 'type' => 'start', 'name' => '接收咨询', 'params' => []],
                    ['idx' => 2, 'type' => 'ai', 'name' => 'AI 生成回复', 'params' => ['model' => 'deepseek-chat', 'system_prompt' => '你是专业的客服助手，请根据用户的咨询内容，用友好、准确、简洁的语气生成回复。若无法确定答案，请引导用户联系人工客服。', 'user_message' => '{question}']],
                    ['idx' => 3, 'type' => 'http', 'name' => '回写答复', 'params' => ['url' => '{reply_api}', 'method' => 'POST', 'headers' => '', 'body' => '']],
                    ['idx' => 4, 'type' => 'end', 'name' => '结束', 'params' => []],
                ],
                'edges' => [
                    ['from' => 1, 'to' => 2, 'label' => '用户问题'],
                    ['from' => 2, 'to' => 3, 'label' => 'AI 回复'],
                    ['from' => 3, 'to' => 4, 'label' => '回写完成'],
                ],
            ]),
            'params_schema' => json_encode([
                ['name' => 'question', 'label' => '用户咨询内容', 'type' => 'textarea', 'required' => true, 'target' => 'user_message'],
                ['name' => 'reply_api', 'label' => '答复回写接口', 'type' => 'text', 'required' => false, 'target' => 'url'],
            ]),
            'status' => 1,
            'create_time' => $now,
            'update_time' => $now,
        ],
    ];
};
