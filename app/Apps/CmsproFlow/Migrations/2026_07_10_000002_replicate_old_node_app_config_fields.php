<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 1:1 复刻旧版 DeFlow（E:\wwwroot\deflow\oldCode）节点应用配置表单
 *
 * 数据来源：cp_app_flow_app 表的预置数据（父子结构）
 *   - 父行（Tid=0）：节点应用本身
 *   - 子行（Tid=父Id）：该节点的表单字段
 *
 * 旧版字段结构：Name(显示名) / Alias(字段名) / Value(默认值) / Type(text|select|codes) / Item(选项"值|标签,值|标签")
 * 新版字段结构：name / title / type / default / placeholder / options[{value,label}]
 *
 * 旧版 Type → 新版 type 映射：
 *   text → text
 *   select → select（Item "1|项目,2|流程" 转为 options 对象数组）
 *   codes → code
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = 'app_cmspro_flow_node_apps';

        // 辅助：解析旧版 Item 格式 "1|项目,2|流程" 为 options 数组
        $parseOptions = function (string $item): array {
            $opts = [];
            foreach (explode(',', $item) as $pair) {
                $parts = explode('|', $pair, 2);
                if (count($parts) === 2) {
                    $opts[] = ['value' => trim($parts[0]), 'label' => trim($parts[1])];
                } else {
                    $opts[] = ['value' => trim($parts[0]), 'label' => trim($parts[0])];
                }
            }
            return $opts;
        };

        // 旧版 select 选项常量
        $flowTypeOpts = $parseOptions('1|项目,2|流程');
        $driveTypeOpts = $parseOptions('1|XML,2|JSON,3|逐个,4|文件夹+XML,5|文件夹+JSON,6|文件锁');
        $flowDataOpts = $parseOptions('0|无,1|XML,2|JSON');
        $uploadTypeOpts = $parseOptions('1|URL,2|FTP,3|阿里云,4|腾讯云,5|七牛云,99|自定义');
        $dbTypeOpts = $parseOptions('1|MySQL,2|SQLServer,3|SQLite,4|Access');
        $httpMethodOpts = [['value' => 'GET', 'label' => 'GET'], ['value' => 'POST', 'label' => 'POST'], ['value' => 'PUT', 'label' => 'PUT'], ['value' => 'DELETE', 'label' => 'DELETE'], ['value' => 'PATCH', 'label' => 'PATCH'], ['value' => 'HEAD', 'label' => 'HEAD']];

        $updates = [

            // ===== flow_start（流程开始）=====
            // 旧版子项：interval(间隔时间, text, 默认30)
            'flow_start' => [
                'inputs' => 0, 'outputs' => 1,
                'fields' => [
                    ['name' => 'interval', 'title' => '请求间隔(秒/次)', 'type' => 'number', 'default' => 30, 'placeholder' => '每次执行间隔的秒数'],
                    ['name' => 'remark', 'title' => '备注', 'type' => 'textarea', 'placeholder' => '节点备注（可选）'],
                ],
            ],

            // ===== flow_end（流程结束）=====
            // 旧版无子项
            'flow_end' => [
                'inputs' => 1, 'outputs' => 0,
                'fields' => [
                    ['name' => 'remark', 'title' => '备注', 'type' => 'textarea', 'placeholder' => '节点备注（可选）'],
                ],
            ],

            // ===== flow_code（执行代码）=====
            // 旧版子项：FlowType(类型, select, 默认1, 1|项目,2|流程) + NodeCodes(执行代码, codes)
            'flow_code' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'flow_type', 'title' => '类型', 'type' => 'select', 'default' => '1', 'options' => $flowTypeOpts],
                    ['name' => 'code', 'title' => '执行代码', 'type' => 'code', 'default' => '', 'placeholder' => 'PHP 代码'],
                ],
            ],

            // ===== http（HTTP请求）=====
            // 旧版子项：FlowType(类型, select, 默认2, 1|项目,2|流程) + flowCode(执行代码, codes) + PostUrl(请求地址, text)
            // 新版 Handler 需：url, method, headers, body, timeout
            'http' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'flow_type', 'title' => '类型', 'type' => 'select', 'default' => '2', 'options' => $flowTypeOpts],
                    ['name' => 'url', 'title' => '请求地址', 'type' => 'text', 'placeholder' => 'https://api.example.com/users'],
                    ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'default' => 'GET', 'options' => $httpMethodOpts],
                    ['name' => 'headers', 'title' => '请求头', 'type' => 'textarea', 'placeholder' => '每行一个，格式：Key: Value'],
                    ['name' => 'body', 'title' => '请求体', 'type' => 'textarea', 'placeholder' => '支持 JSON / 纯文本'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                    ['name' => 'code', 'title' => '执行代码', 'type' => 'code', 'default' => '', 'placeholder' => '自定义处理代码（可选）'],
                ],
            ],

            // ===== file_import（文件导入）=====
            // 旧版子项：inPatch(读取路径, text) + interval(间隔时间, text, 默认10) + amount(并行任务, text, 默认3) + driveType(驱动方式, select, 默认1) + flowData(数据流转, select, 默认0)
            'file_import' => [
                'inputs' => 0, 'outputs' => 1,
                'fields' => [
                    ['name' => 'path', 'title' => '读取路径', 'type' => 'text', 'placeholder' => '/path/to/input'],
                    ['name' => 'interval', 'title' => '间隔时间(秒/次)', 'type' => 'number', 'default' => 10],
                    ['name' => 'amount', 'title' => '并行任务(个)', 'type' => 'number', 'default' => 3],
                    ['name' => 'driver', 'title' => '驱动方式', 'type' => 'select', 'default' => '1', 'options' => $driveTypeOpts],
                    ['name' => 'flow_data', 'title' => '数据流转', 'type' => 'select', 'default' => '0', 'options' => $flowDataOpts],
                ],
            ],

            // ===== file_export（文件导出）=====
            // 旧版子项：outPatch(输出路径, text)
            'file_export' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'path', 'title' => '输出路径', 'type' => 'text', 'placeholder' => '/path/to/output'],
                    ['name' => 'content', 'title' => '内容', 'type' => 'textarea', 'placeholder' => '要写入的内容'],
                ],
            ],

            // ===== download（文件下载）=====
            // 旧版子项：downloadList(下载列表, codes)
            'download' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'url', 'title' => '下载URL', 'type' => 'text', 'placeholder' => 'https://example.com/file.zip'],
                    ['name' => 'save_path', 'title' => '保存路径', 'type' => 'text', 'placeholder' => '/path/to/save'],
                    ['name' => 'download_list', 'title' => '下载列表', 'type' => 'code', 'default' => '', 'placeholder' => '批量下载列表（每行一个URL）'],
                ],
            ],

            // ===== upload（文件上传）=====
            // 旧版子项：uploadList(上传列表, codes) + uploadType(上传类型, select, 默认1) + uploadCofing(上传配置, codes)
            'upload' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'file_path', 'title' => '文件路径', 'type' => 'text', 'placeholder' => '/path/to/file'],
                    ['name' => 'url', 'title' => '上传URL', 'type' => 'text', 'placeholder' => 'https://example.com/upload'],
                    ['name' => 'upload_type', 'title' => '上传类型', 'type' => 'select', 'default' => '1', 'options' => $uploadTypeOpts],
                    ['name' => 'upload_config', 'title' => '上传配置', 'type' => 'code', 'default' => '', 'placeholder' => '上传配置（JSON格式）'],
                    ['name' => 'upload_list', 'title' => '上传列表', 'type' => 'code', 'default' => '', 'placeholder' => '批量上传列表'],
                ],
            ],

            // ===== file_copy（文件复制）=====
            // 旧版子项：fileCopyNum(复制数量, text, 默认1) + fileCopySuffix(后缀命名, text, 默认00)
            'file_copy' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'source', 'title' => '源路径', 'type' => 'text', 'placeholder' => '/path/to/source'],
                    ['name' => 'target', 'title' => '目标路径', 'type' => 'text', 'placeholder' => '/path/to/target'],
                    ['name' => 'copy_num', 'title' => '复制数量', 'type' => 'number', 'default' => 1],
                    ['name' => 'copy_suffix', 'title' => '后缀命名', 'type' => 'text', 'default' => '00', 'placeholder' => '如 00, 01 等'],
                ],
            ],

            // ===== folder_open（打开目录）=====
            // 旧版子项：folderHierarchy(打开层级, text, 默认1)
            'folder_open' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'path', 'title' => '目录路径', 'type' => 'text', 'placeholder' => '/path/to/folder'],
                    ['name' => 'hierarchy', 'title' => '打开层级', 'type' => 'number', 'default' => 1, 'placeholder' => '目录层级深度'],
                ],
            ],

            // ===== folder_put（写入目录）=====
            // 旧版子项：folderHierarchy(放入层级, text, 默认1) + fileCount(文件数量, text, 默认0) + folderName(设置名称, text)
            'folder_put' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'path', 'title' => '目录路径', 'type' => 'text', 'placeholder' => '/path/to/folder'],
                    ['name' => 'content', 'title' => '内容', 'type' => 'textarea', 'placeholder' => '要写入的内容'],
                    ['name' => 'hierarchy', 'title' => '放入层级', 'type' => 'number', 'default' => 1],
                    ['name' => 'file_count', 'title' => '文件数量', 'type' => 'number', 'default' => 0],
                    ['name' => 'folder_name', 'title' => '设置名称', 'type' => 'text', 'placeholder' => '自定义文件夹名称'],
                ],
            ],

            // ===== delete_file（删除文件）=====
            // 旧版子项：deleteFileList(文件列表, codes)
            'delete_file' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'path', 'title' => '文件路径', 'type' => 'text', 'placeholder' => '/path/to/file'],
                    ['name' => 'file_list', 'title' => '文件列表', 'type' => 'code', 'default' => '', 'placeholder' => '批量删除文件列表（每行一个路径）'],
                ],
            ],

            // ===== zip（文件压缩）=====
            'zip' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'source', 'title' => '源路径', 'type' => 'text', 'placeholder' => '/path/to/source'],
                    ['name' => 'target', 'title' => '目标路径', 'type' => 'text', 'placeholder' => '/path/to/archive.zip'],
                ],
            ],

            // ===== unzip（文件解压）=====
            'unzip' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'source', 'title' => '压缩包路径', 'type' => 'text', 'placeholder' => '/path/to/archive.zip'],
                    ['name' => 'target', 'title' => '解压目标路径', 'type' => 'text', 'placeholder' => '/path/to/extract'],
                ],
            ],

            // ===== database（数据库操作）=====
            // 旧版子项：databaseType(数据库类型, select, 默认1, 1|MySQL,2|SQLServer,3|SQLite,4|Access) + databaseConfig(数据库配置, codes)
            // 新版 Handler 需：connection, sql
            'database' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'database_type', 'title' => '数据库类型', 'type' => 'select', 'default' => '1', 'options' => $dbTypeOpts],
                    ['name' => 'connection', 'title' => '数据库连接', 'type' => 'text', 'default' => '', 'placeholder' => '留空使用默认连接'],
                    ['name' => 'sql', 'title' => 'SQL语句', 'type' => 'textarea', 'placeholder' => '仅支持 SELECT 查询，如 SELECT * FROM users WHERE id = ?'],
                    ['name' => 'database_config', 'title' => '数据库配置', 'type' => 'code', 'default' => '', 'placeholder' => '自定义数据库连接配置（JSON）'],
                ],
            ],

            // ===== api_interface（API接口）=====
            // 旧版子项：apiInterfaceUrl(接口地址, text) + apiInterfacePost(请求信息, codes)
            // 新版 Handler 需：url, method, params, timeout
            'api_interface' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'url', 'title' => '接口地址', 'type' => 'text', 'placeholder' => 'https://api.example.com/data'],
                    ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'default' => 'GET', 'options' => $httpMethodOpts],
                    ['name' => 'params', 'title' => '参数(JSON)', 'type' => 'textarea', 'placeholder' => '{"key": "value"}'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                    ['name' => 'request_code', 'title' => '请求信息', 'type' => 'code', 'default' => '', 'placeholder' => '自定义请求处理代码（可选）'],
                ],
            ],

            // ===== app_call（应用调用）=====
            // 旧版无对应节点，新版独有
            'app_call' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'app_id', 'title' => '目标应用', 'type' => 'app_select'],
                    ['name' => 'api_endpoint', 'title' => 'API端点', 'type' => 'api_select'],
                    ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'default' => 'GET', 'options' => $httpMethodOpts],
                    ['name' => 'params', 'title' => '参数(JSON)', 'type' => 'textarea', 'placeholder' => '{"key": "value"}'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                ],
            ],

            // ===== ai_model（AI模型调用）=====
            // 旧版无对应节点，新版独有
            'ai_model' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'model', 'title' => '模型名称', 'type' => 'text', 'default' => 'deepseek-chat', 'placeholder' => 'deepseek-chat / gpt-4o 等'],
                    ['name' => 'system_prompt', 'title' => '系统提示词', 'type' => 'textarea', 'default' => '你是一个有用的AI助手。'],
                    ['name' => 'user_message', 'title' => '用户消息', 'type' => 'textarea', 'placeholder' => '留空则自动取上游节点输出'],
                    ['name' => 'temperature', 'title' => '温度', 'type' => 'number', 'default' => 0.7, 'placeholder' => '0~2，越高越发散'],
                    ['name' => 'max_tokens', 'title' => '最大Token数', 'type' => 'number', 'default' => 4096],
                    ['name' => 'stream', 'title' => '流式输出', 'type' => 'switch', 'default' => false],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 60],
                    ['name' => 'max_tool_rounds', 'title' => '工具调用轮数', 'type' => 'number', 'default' => 5, 'placeholder' => '启用工具时的最大回填轮数（1~10）'],
                ],
            ],

            // ===== flow_relay（节点流转）=====
            // 旧版无子项
            'flow_relay' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'remark', 'title' => '备注', 'type' => 'textarea', 'placeholder' => '节点备注或变量映射说明（可选）'],
                ],
            ],

            // ===== flow_condition（条件分支）=====
            // 旧版无子项，前端有专门分支规则配置区
            'flow_condition' => [
                'inputs' => 1, 'outputs' => 2,
                'fields' => [],
            ],
        ];

        foreach ($updates as $alias => $config) {
            DB::table($table)->where('alias', $alias)->update([
                'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down(): void
    {
        // 不可逆
    }
};
