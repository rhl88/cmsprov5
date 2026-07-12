<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 补齐桌面端节点应用
 *
 * 新增「桌面工具」分类，并录入与 CmsproLocalservice Go 客户端一一对应的
 * 33 个桌面端节点应用（browser 12 / file 9 / process 4 / service 4 / system 4）。
 *
 * 桌面端节点约定：
 * - handler 存 JSON 数组，标记支持的执行环境（["windows","linux"] 或 ["windows"]）
 * - local_handler 存对应的 Go 任务类型（如 browser.screenshot、file.read）
 * - config 含 inputs/outputs/fields/description，fields 与 Go handler 的 params 精确对齐
 *
 * 平台差异说明：
 * - service.* 服务管理任务仅支持 Windows（Go 端 ensureWindows 守卫）
 * - browser.open_interactive 依赖 CreateProcessAsUser Win32 API，仅 Windows
 */
return new class extends Migration
{
    public function up(): void
    {
        $classTable = 'app_cmspro_flow_node_app_classes';
        $appTable = 'app_cmspro_flow_node_apps';

        if (!Schema::hasTable($appTable) || !Schema::hasTable($classTable)) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        // 已录入则跳过，避免重复
        if (DB::table($appTable)->where('alias', 'desk_browser_open')->exists()) {
            return;
        }

        // 新增「桌面工具」分类
        $classId = DB::table($classTable)->insertGetId([
            'parent_id' => 0,
            'name' => '桌面工具',
            'sort' => 10,
            'status' => 1,
            'create_time' => $now,
            'update_time' => $now,
        ]);

        $win = json_encode(['windows'], JSON_UNESCAPED_UNICODE);
        $winLinux = json_encode(['windows', 'linux'], JSON_UNESCAPED_UNICODE);

        // [name, alias, local_handler, handler(JSON), icon, sort, config]
        $nodes = [
            // ===== 浏览器自动化 =====
            ['打开浏览器', 'desk_browser_open', 'browser.open', $winLinux, 'fa fa-chrome', 101, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '在桌面端启动一个浏览器实例（基于 Chrome/Edge，无头或有头），返回 browser_id 供后续浏览器节点复用。适合网页自动化流程的起始节点。',
                'fields' => [
                    ['name' => 'headless', 'title' => '无头模式', 'type' => 'switch', 'default' => true],
                ],
            ]],
            ['打开可视浏览器', 'desk_browser_open_interactive', 'browser.open_interactive', $win, 'fa fa-desktop', 102, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '在当前用户交互桌面会话中启动可见浏览器（绕过 Session 0 隔离），返回 browser_id。适合需人工介入（如扫码登录）的场景。仅支持 Windows。',
                'fields' => [
                    ['name' => 'debug_port', 'title' => '调试端口', 'type' => 'number', 'default' => 9222],
                ],
            ]],
            ['浏览器导航', 'desk_browser_navigate', 'browser.navigate', $winLinux, 'fa fa-location-arrow', 103, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '控制指定浏览器实例导航到目标 URL，可选等待秒数。返回页面标题。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text', 'placeholder' => '上游打开浏览器节点返回的 browser_id'],
                    ['name' => 'url', 'title' => '目标URL', 'type' => 'text', 'placeholder' => 'https://example.com'],
                    ['name' => 'wait_seconds', 'title' => '等待秒数', 'type' => 'number', 'default' => 0],
                ],
            ]],
            ['网页截图', 'desk_browser_screenshot', 'browser.screenshot', $winLinux, 'fa fa-camera', 104, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '对当前页面或指定元素截图，返回 base64 编码的 PNG 图片。留空选择器则截取整个可视区域。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'selector', 'title' => '元素选择器', 'type' => 'text', 'placeholder' => '留空截取整页，如 #main、.content'],
                ],
            ]],
            ['执行JS脚本', 'desk_browser_execute', 'browser.execute', $winLinux, 'fa fa-code', 105, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '在页面上下文执行 JavaScript 并返回结果。可勾选等待 Promise 处理异步脚本。适合提取页面数据、操作 DOM。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'script', 'title' => 'JS脚本', 'type' => 'textarea', 'placeholder' => 'return document.title;'],
                    ['name' => 'await_promise', 'title' => '等待Promise', 'type' => 'switch', 'default' => false],
                ],
            ]],
            ['获取Cookie', 'desk_browser_get_cookies', 'browser.get_cookies', $winLinux, 'fa fa-clipboard', 106, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '获取当前页面的全部 Cookie（name/value/domain/path）。适合登录后保存会话凭证。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                ],
            ]],
            ['设置Cookie', 'desk_browser_set_cookies', 'browser.set_cookies', $winLinux, 'fa fa-clipboard', 107, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '为浏览器设置一组 Cookie，实现免登录访问。cookies 为 JSON 数组，每项含 name/value/domain/path。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'cookies', 'title' => 'Cookie数组', 'type' => 'textarea', 'placeholder' => '[{"name":"sid","value":"xxx","domain":".example.com","path":"/"}]'],
                ],
            ]],
            ['点击元素', 'desk_browser_click', 'browser.click', $winLinux, 'fa fa-hand-pointer-o', 108, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '点击匹配选择器的页面元素。适合触发按钮、链接、表单提交。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'selector', 'title' => '元素选择器', 'type' => 'text', 'placeholder' => '如 #submit、button.login'],
                ],
            ]],
            ['输入文本', 'desk_browser_input', 'browser.input', $winLinux, 'fa fa-keyboard-o', 109, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '向匹配选择器的输入框填入文本。适合填写账号、密码、搜索词。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'selector', 'title' => '元素选择器', 'type' => 'text', 'placeholder' => '如 #username、input[name=pwd]'],
                    ['name' => 'value', 'title' => '输入内容', 'type' => 'text'],
                ],
            ]],
            ['等待元素', 'desk_browser_wait_for', 'browser.wait_for', $winLinux, 'fa fa-hourglass-half', 110, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '等待匹配选择器的元素可见，超时抛错。适合等待页面异步加载完成后再操作。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'selector', 'title' => '元素选择器', 'type' => 'text'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                ],
            ]],
            ['设置请求头', 'desk_browser_set_headers', 'browser.set_headers', $winLinux, 'fa fa-list', 111, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '为浏览器后续请求设置额外 HTTP 请求头（如 User-Agent、Referer、Authorization）。headers 为 JSON 对象。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                    ['name' => 'headers', 'title' => '请求头(JSON)', 'type' => 'textarea', 'placeholder' => '{"User-Agent":"Mozilla/5.0","Referer":"https://example.com"}'],
                ],
            ]],
            ['关闭浏览器', 'desk_browser_close', 'browser.close', $winLinux, 'fa fa-times-circle', 112, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '关闭指定浏览器实例，释放资源。网页自动化流程结束时调用。',
                'fields' => [
                    ['name' => 'browser_id', 'title' => '浏览器ID', 'type' => 'text'],
                ],
            ]],

            // ===== 文件操作 =====
            ['读取文件', 'desk_file_read', 'file.read', $winLinux, 'fa fa-file-text-o', 201, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '读取本地文件内容，返回文本或 base64。适合读取配置、数据文件供下游处理。',
                'fields' => [
                    ['name' => 'path', 'title' => '文件路径', 'type' => 'text', 'placeholder' => 'C:\\data\\input.txt 或 /home/data/input.txt'],
                    ['name' => 'encoding', 'title' => '编码', 'type' => 'select', 'options' => ['utf8', 'base64'], 'default' => 'utf8'],
                ],
            ]],
            ['写入文件', 'desk_file_write', 'file.write', $winLinux, 'fa fa-pencil-square-o', 202, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '将内容写入本地文件，可选追加模式。目标文件不存在时自动创建。适合持久化流程结果。',
                'fields' => [
                    ['name' => 'path', 'title' => '文件路径', 'type' => 'text'],
                    ['name' => 'content', 'title' => '内容', 'type' => 'textarea'],
                    ['name' => 'append', 'title' => '追加模式', 'type' => 'switch', 'default' => false],
                ],
            ]],
            ['文件是否存在', 'desk_file_exists', 'file.exists', $winLinux, 'fa fa-question-circle-o', 203, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '判断指定路径的文件或目录是否存在，返回布尔值。适合条件分支前的存在性检查。',
                'fields' => [
                    ['name' => 'path', 'title' => '路径', 'type' => 'text'],
                ],
            ]],
            ['列出目录', 'desk_file_list', 'file.list', $winLinux, 'fa fa-folder-open-o', 204, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '列出目录下的文件和子目录，返回每项的名称/是否目录/大小/修改时间。适合批量遍历文件。',
                'fields' => [
                    ['name' => 'path', 'title' => '目录路径', 'type' => 'text'],
                ],
            ]],
            ['删除文件', 'desk_file_delete', 'file.delete', $winLinux, 'fa fa-trash-o', 205, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '删除指定文件或目录（递归删除）。适合清理临时文件。请谨慎使用。',
                'fields' => [
                    ['name' => 'path', 'title' => '路径', 'type' => 'text'],
                ],
            ]],
            ['创建目录', 'desk_file_mkdir', 'file.mkdir', $winLinux, 'fa fa-folder-o', 206, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '创建目录（含多级父目录）。目录已存在时不报错。适合准备输出目录。',
                'fields' => [
                    ['name' => 'path', 'title' => '目录路径', 'type' => 'text'],
                ],
            ]],
            ['移动文件', 'desk_file_move', 'file.move', $winLinux, 'fa fa-arrows', 207, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '移动或重命名文件/目录。适合文件归档、整理。',
                'fields' => [
                    ['name' => 'src', 'title' => '源路径', 'type' => 'text'],
                    ['name' => 'dst', 'title' => '目标路径', 'type' => 'text'],
                ],
            ]],
            ['复制文件', 'desk_file_copy', 'file.copy', $winLinux, 'fa fa-files-o', 208, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '复制单个文件到目标路径（暂不支持目录）。适合文件备份。',
                'fields' => [
                    ['name' => 'src', 'title' => '源文件', 'type' => 'text'],
                    ['name' => 'dst', 'title' => '目标文件', 'type' => 'text'],
                ],
            ]],
            ['文件信息', 'desk_file_info', 'file.info', $winLinux, 'fa fa-info-circle', 209, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '获取文件/目录的元信息（名称、是否目录、大小、权限、修改时间）。文件不存在时返回 exists=false。',
                'fields' => [
                    ['name' => 'path', 'title' => '路径', 'type' => 'text'],
                ],
            ]],

            // ===== 进程管理 =====
            ['进程列表', 'desk_process_list', 'process.list', $winLinux, 'fa fa-list-ul', 301, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '列出系统运行中的进程，可按关键字过滤。适合监控、检测目标程序是否运行。',
                'fields' => [
                    ['name' => 'filter', 'title' => '过滤关键字', 'type' => 'text', 'placeholder' => '留空列出全部，如 chrome'],
                ],
            ]],
            ['启动进程', 'desk_process_start', 'process.start', $winLinux, 'fa fa-play-circle-o', 302, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '启动指定可执行程序，返回 PID。args 为 JSON 数组形式的命令行参数。适合拉起外部程序。',
                'fields' => [
                    ['name' => 'executable', 'title' => '可执行文件', 'type' => 'text', 'placeholder' => 'C:\\Windows\\notepad.exe 或 /usr/bin/vim'],
                    ['name' => 'args', 'title' => '参数(JSON数组)', 'type' => 'textarea', 'placeholder' => '["-a","value"]'],
                ],
            ]],
            ['结束进程(PID)', 'desk_process_kill', 'process.kill', $winLinux, 'fa fa-stop-circle-o', 303, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '按 PID 强制终止进程。适合结束由启动进程节点拉起的程序。',
                'fields' => [
                    ['name' => 'pid', 'title' => '进程PID', 'type' => 'number'],
                ],
            ]],
            ['结束进程(名称)', 'desk_process_kill_by_name', 'process.kill_by_name', $winLinux, 'fa fa-stop-circle', 304, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '按进程名批量终止进程（Windows: taskkill /IM，Linux: pkill -f）。未匹配到进程不报错。',
                'fields' => [
                    ['name' => 'name', 'title' => '进程名', 'type' => 'text', 'placeholder' => '如 chrome.exe、python'],
                ],
            ]],

            // ===== Windows 服务（仅 Windows）=====
            ['服务列表', 'desk_service_list', 'service.list', $win, 'fa fa-server', 401, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '列出 Windows 系统服务及运行状态，可按名称过滤。仅支持 Windows。',
                'fields' => [
                    ['name' => 'filter', 'title' => '过滤关键字', 'type' => 'text', 'placeholder' => '留空列出全部'],
                ],
            ]],
            ['服务状态', 'desk_service_status', 'service.status', $win, 'fa fa-heartbeat', 402, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '查询指定 Windows 服务的运行状态（RUNNING/STOPPED 等）。仅支持 Windows。',
                'fields' => [
                    ['name' => 'name', 'title' => '服务名', 'type' => 'text', 'placeholder' => '如 MySQL、W3SVC'],
                ],
            ]],
            ['启动服务', 'desk_service_start', 'service.start', $win, 'fa fa-toggle-on', 403, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '启动指定 Windows 服务。需管理员权限。仅支持 Windows。',
                'fields' => [
                    ['name' => 'name', 'title' => '服务名', 'type' => 'text'],
                ],
            ]],
            ['停止服务', 'desk_service_stop', 'service.stop', $win, 'fa fa-toggle-off', 404, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '停止指定 Windows 服务。需管理员权限。仅支持 Windows。',
                'fields' => [
                    ['name' => 'name', 'title' => '服务名', 'type' => 'text'],
                ],
            ]],

            // ===== 系统 =====
            ['执行命令', 'desk_system_exec', 'system.exec', $winLinux, 'fa fa-terminal', 501, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '执行单条 shell 命令（Windows: cmd /C，Linux: sh -c），返回标准输出与退出码。Windows 输出自动 GBK 转 UTF-8。',
                'fields' => [
                    ['name' => 'command', 'title' => '命令', 'type' => 'text', 'placeholder' => '如 dir、ls -al'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                ],
            ]],
            ['执行脚本', 'desk_system_script', 'system.script', $winLinux, 'fa fa-file-code-o', 502, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '执行多行脚本，按类型选择解释器（bat/ps1/sh/python）。自动处理编码与临时文件。适合复杂批处理逻辑。',
                'fields' => [
                    ['name' => 'script', 'title' => '脚本内容', 'type' => 'textarea'],
                    ['name' => 'type', 'title' => '脚本类型', 'type' => 'select', 'options' => ['bat', 'ps1', 'sh', 'python'], 'default' => 'bat'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 60],
                ],
            ]],
            ['系统信息', 'desk_system_info', 'system.info', $winLinux, 'fa fa-microchip', 503, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '获取运行环境信息（操作系统、架构、CPU 核数、Go 版本）。适合环境探测。',
                'fields' => [],
            ]],
            ['网络信息', 'desk_system_network', 'system.network', $winLinux, 'fa fa-sitemap', 504, [
                'inputs' => 1, 'outputs' => 1,
                'description' => '获取本机网络接口信息（主机名、网卡名称、MAC、MTU、IP 地址）。适合网络诊断。',
                'fields' => [],
            ]],
        ];

        $rows = [];
        foreach ($nodes as [$name, $alias, $localHandler, $handler, $icon, $sort, $config]) {
            $rows[] = [
                'class_id' => $classId,
                'name' => $name,
                'alias' => $alias,
                'icon' => $icon,
                'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
                'port_type' => 'all',
                'handler' => $handler,
                'local_handler' => $localHandler,
                'status' => 1,
                'sort' => $sort,
                'create_time' => $now,
                'update_time' => $now,
            ];
        }

        DB::table($appTable)->insert($rows);
    }

    public function down(): void
    {
        $classTable = 'app_cmspro_flow_node_app_classes';
        $appTable = 'app_cmspro_flow_node_apps';

        if (Schema::hasTable($appTable)) {
            DB::table($appTable)->where('alias', 'like', 'desk_%')->delete();
        }
        if (Schema::hasTable($classTable)) {
            DB::table($classTable)->where('name', '桌面工具')->where('parent_id', 0)->delete();
        }
    }
};
