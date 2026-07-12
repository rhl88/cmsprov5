// internal/phpbridge/worker.go
package phpbridge

import (
	"bufio"
	"encoding/json"
	"fmt"
	"io"
	"os/exec"
	"sync"
	"time"
)

// EvalRequest PHP 求值请求
type EvalRequest struct {
	ID       string                 `json:"id"`
	Code     string                 `json:"code"`
	Context  map[string]interface{} `json:"context"`
	FormData map[string]interface{} `json:"form_data"`
}

// EvalResponse PHP 求值响应
type EvalResponse struct {
	ID      string `json:"id"`
	Success bool   `json:"success"`
	Data    string `json:"data"`
	Error   string `json:"error"`
}

// Worker 单个常驻 PHP 进程
type Worker struct {
	cmd    *exec.Cmd
	stdin  io.WriteCloser
	stdout *bufio.Scanner
	mu     sync.Mutex
	closed bool
}

// NewWorker 启动一个 PHP worker 进程
//
// phpBin: PHP 可执行文件路径（如 php/php.exe）
// bridgePath: bridge.php 脚本路径
func NewWorker(phpBin, bridgePath string) (*Worker, error) {
	cmd := exec.Command(phpBin, bridgePath)

	stdin, err := cmd.StdinPipe()
	if err != nil {
		return nil, fmt.Errorf("创建 stdin 管道失败: %w", err)
	}
	stdout, err := cmd.StdoutPipe()
	if err != nil {
		return nil, fmt.Errorf("创建 stdout 管道失败: %w", err)
	}

	if err := cmd.Start(); err != nil {
		return nil, fmt.Errorf("启动 PHP 进程失败: %w", err)
	}

	// 扩大 scanner 缓冲，避免 PHP 返回大数组序列化结果超 64KB 时 Scan() 误判失败
	scanner := bufio.NewScanner(stdout)
	scanner.Buffer(make([]byte, 0, 64*1024), 8*1024*1024) // 最大 8MB

	return &Worker{
		cmd:    cmd,
		stdin:  stdin,
		stdout: scanner,
	}, nil
}

// Eval 执行一次 PHP 代码求值（线程安全：同一 worker 串行）
//
// timeout 为求值超时时间，0 表示不超时（不推荐，仅用于测试）。
// 超时后 worker 被标记为关闭并关闭 stdin，避免复用处于不确定状态的进程。
// PHP 侧的 set_time_limit(30) 是主要超时防护，Go 侧超时是兜底。
func (w *Worker) Eval(req *EvalRequest, timeout time.Duration) (*EvalResponse, error) {
	w.mu.Lock()
	defer w.mu.Unlock()

	if w.closed {
		return nil, fmt.Errorf("worker 已关闭")
	}

	data, err := json.Marshal(req)
	if err != nil {
		return nil, fmt.Errorf("序列化请求失败: %w", err)
	}
	data = append(data, '\n')

	if _, err := w.stdin.Write(data); err != nil {
		w.closed = true
		return nil, fmt.Errorf("写入 stdin 失败: %w", err)
	}

	// 带超时读取响应
	type scanResult struct {
		resp *EvalResponse
		err  error
	}
	ch := make(chan scanResult, 1)
	go func() {
		if !w.stdout.Scan() {
			e := w.stdout.Err()
			if e == nil {
				e = fmt.Errorf("PHP 进程提前退出")
			}
			ch <- scanResult{nil, fmt.Errorf("读取 stdout 失败: %w", e)}
			return
		}
		var resp EvalResponse
		if err := json.Unmarshal([]byte(w.stdout.Text()), &resp); err != nil {
			ch <- scanResult{nil, fmt.Errorf("解析响应失败: %w (raw: %s)", err, w.stdout.Text())}
			return
		}
		ch <- scanResult{&resp, nil}
	}()

	if timeout <= 0 {
		r := <-ch
		return r.resp, r.err
	}

	select {
	case r := <-ch:
		return r.resp, r.err
	case <-time.After(timeout):
		// 超时：标记 closed 并关闭 stdin，让 bridge.php 的 fgets 返回 false 退出循环
		// goroutine 会在 PHP 进程退出后自然结束（stdin 关闭 → fgets false → PHP 退出 → stdout EOF → Scan false）
		w.closed = true
		w.stdin.Close()
		return nil, fmt.Errorf("PHP 求值超时（%s），worker 已关闭", timeout)
	}
}

// Close 关闭 worker 进程
//
// 在锁内仅标记 closed + 关闭 stdin，释放锁后带超时等待 PHP 进程退出，
// 避免 PHP 进程不退出时 cmd.Wait() 永久阻塞持有锁，导致所有 Eval 调用死锁。
func (w *Worker) Close() error {
	w.mu.Lock()
	if w.closed {
		w.mu.Unlock()
		return nil
	}
	w.closed = true
	w.stdin.Close()
	w.mu.Unlock()

	// 带超时等待 PHP 进程退出，避免不退出进程导致死锁
	done := make(chan error, 1)
	go func() { done <- w.cmd.Wait() }()
	select {
	case err := <-done:
		return err
	case <-time.After(3 * time.Second):
		w.cmd.Process.Kill()
		return <-done
	}
}

// PID 返回 worker 进程 PID（用于调试）
func (w *Worker) PID() int {
	return w.cmd.Process.Pid
}
