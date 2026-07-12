<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 完善所有节点应用：补全 handler 类名 + 添加 AI 可理解的 description
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = 'app_cmspro_flow_node_apps';

        // alias => [handler类名, description]
        $updates = [
            'flow_start' => ['StartHandler', '流程起始节点。接收外部输入参数，初始化流程上下文。每个流程必须有且仅有一个开始节点。可配置请求间隔（定时触发时每次执行的间隔秒数）。'],
            'flow_end' => ['EndHandler', '流程结束节点。终止流程执行并输出最终结果。每个流程必须有且仅有一个结束节点。'],
            'flow_relay' => ['RelayHandler', '节点流转。将上游数据原样传递给下游，不做任何处理。用于连接分支或延长流程链路。'],
            'flow_condition' => ['ConditionHandler', '条件分支节点。根据上游数据动态判断走哪个分支（是/否/默认）。在分支规则配置区设置比较表达式，如 {{node1.data.status}} == 200。'],
            'flow_code' => ['CodeHandler', '执行自定义 PHP 代码。可在代码中使用 $formData（节点配置）和 $context（上游输出）变量。禁止使用 exec/system/eval 等危险函数。适合数据转换、格式化等自定义逻辑。'],
            'http' => ['HttpHandler', '发起 HTTP/HTTPS 请求。支持 GET/POST/PUT/DELETE/PATCH/HEAD 方法，可自定义请求头、请求体、超时时间。内置 SSRF 防护，禁止访问内网地址。适合调用第三方 API、获取网页数据。'],
            'database' => ['DatabaseHandler', '执行数据库查询。仅支持 SELECT 查询（安全限制），可指定数据库连接或使用默认连接。适合从数据库读取数据供下游处理。'],
            'api_interface' => ['ApiHandler', '调用外部 API 接口。类似 HTTP 节点但更简洁，支持 URL/方法/参数/超时配置。适合简单的 API 数据获取场景。'],
            'app_call' => ['AppCallHandler', '调用本系统中其他 CmsPro 应用的 API。可选择目标应用和 API 端点，自动携带认证信息。适合跨应用数据交互。'],
            'ai_model' => ['AiHandler', '调用 AI 大模型（如 DeepSeek/GPT-4o）。支持系统提示词、温度、最大 Token、流式输出等配置。可启用工具调用（Agent 模式），AI 可自主调用其他节点工具完成任务。'],
            'file_import' => ['FileImportHandler', '从本地文件或目录读取数据。支持多种驱动方式（XML/JSON/逐个/文件夹批量），可配置并行任务数和间隔时间。适合批量文件数据导入流程。'],
            'file_export' => ['FileExportHandler', '将数据写入本地文件。内容可来自节点配置或上游输出。自动创建目标目录。适合将流程处理结果持久化到文件。'],
            'download' => ['DownloadHandler', '从 URL 下载文件到本地。支持单个 URL 下载或批量下载列表（每行一个 URL）。适合获取远程文件资源。'],
            'upload' => ['UploadHandler', '将本地文件上传到指定 URL。当前支持 URL 上传方式（multipart/form-data）。适合将流程中生成的文件推送到外部服务。'],
            'file_copy' => ['FileCopyHandler', '复制文件到目标路径。支持多份复制（带序号后缀命名）和单份复制。适合文件备份和分发场景。'],
            'folder_open' => ['FolderOpenHandler', '列出目录下的文件和子目录。支持层级深度控制（递归扫描子目录）。适合遍历文件系统、获取文件清单。'],
            'folder_put' => ['FolderPutHandler', '将内容写入指定目录。自动生成文件名，可自定义子文件夹名称。适合按目录归档存储流程输出数据。'],
            'delete_file' => ['DeleteFileHandler', '删除指定文件。支持单个删除或批量删除（文件列表每行一个路径）。仅删除文件，不删除目录。适合清理临时文件。'],
            'zip' => ['ZipHandler', '将文件或目录压缩为 ZIP 包。支持递归压缩整个目录树。适合文件打包归档。'],
            'unzip' => ['UnzipHandler', '解压 ZIP 压缩包到指定目录。适合解压下载的压缩文件或处理上传的压缩包。'],
        ];

        foreach ($updates as $alias => [$handler, $description]) {
            // 读取当前 config
            $row = DB::table($table)->where('alias', $alias)->first();
            if (!$row) {
                continue;
            }

            $config = json_decode($row->config, true) ?: [];
            $config['description'] = $description;

            DB::table($table)->where('alias', $alias)->update([
                'handler' => $handler,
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
