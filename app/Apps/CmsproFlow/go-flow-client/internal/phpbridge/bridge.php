<?php
/**
 * bridge.php — PHP 桥接常驻脚本
 *
 * 由 Go 进程池启动，循环读取 stdin 的 JSON 行，执行 PHP 代码，
 * 将结果作为 JSON 行写入 stdout。空行或 EOF 时退出。
 *
 * 输入协议（stdin，每行一个 JSON）：
 * {"id":"req_1","code":"<?php return 1+1;","context":{"outputs":[]},"form_data":{}}
 *
 * 输出协议（stdout，每行一个 JSON）：
 * {"id":"req_1","success":true,"data":2}
 * {"id":"req_1","success":false,"error":"语法错误..."}
 */

// 常驻管道场景下 stdout 为全缓冲，开启隐式刷新，确保每次 echo 后立即 flush 到管道，避免 Go 端 bufio.Scanner 死锁
ob_implicit_flush(true);

// 限制单次求值执行时间（PHP CLI 下 max_execution_time 不生效，必须用 set_time_limit）
set_time_limit(30);

// 禁用危险函数（与 php.ini disable_functions 双层防护，列表保持一致）
$forbidden = ['exec', 'system', 'passthru', 'shell_exec', 'proc_open', 'popen', 'eval', 'pcntl_exec', 'pcntl_fork'];

while (($line = fgets(STDIN)) !== false) {
    $line = trim($line);
    if ($line === '') {
        continue;
    }

    $req = json_decode($line, true);
    if (!is_array($req) || !isset($req['id'])) {
        echo json_encode(['id' => '', 'success' => false, 'error' => '无效请求'], JSON_UNESCAPED_UNICODE) . "\n";
        continue;
    }

    $reqId = $req['id'];
    $code = $req['code'] ?? '';
    $context = $req['context'] ?? [];
    $formData = $req['form_data'] ?? [];

    if ($code === '') {
        echo json_encode(['id' => $reqId, 'success' => false, 'error' => '代码为空'], JSON_UNESCAPED_UNICODE) . "\n";
        continue;
    }

    // 危险函数检测
    $blocked = null;
    foreach ($forbidden as $fn) {
        if (preg_match('/\b' . preg_quote($fn, '/') . '\s*\(/i', $code)) {
            $blocked = $fn;
            break;
        }
    }
    if ($blocked !== null) {
        echo json_encode(['id' => $reqId, 'success' => false, 'error' => '禁止函数: ' . $blocked], JSON_UNESCAPED_UNICODE) . "\n";
        continue;
    }

    try {
        $closure = function ($formData, $context) use ($code) {
            return eval('?>' . $code);
        };
        $result = $closure($formData, $context);

        $data = $result === null ? '' : (is_string($result) ? $result : json_encode($result, JSON_UNESCAPED_UNICODE));
        echo json_encode(['id' => $reqId, 'success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE) . "\n";
    } catch (\Throwable $e) {
        echo json_encode(['id' => $reqId, 'success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    }
}
