// internal/phpbridge/pool.go
package phpbridge

import (
	"fmt"
	"sync"
	"time"
)

// 默认求值超时（比 bridge.php 的 set_time_limit(30) 多 5 秒兜底）
const defaultEvalTimeout = 35 * time.Second

// Pool PHP 进程池
type Pool struct {
	workers     []*Worker
	available   chan *Worker
	mu          sync.Mutex
	phpBin      string
	bridge      string
	evalTimeout time.Duration
}

// NewPool 创建进程池并启动 size 个 worker
func NewPool(phpBin, bridgePath string, size int) (*Pool, error) {
	if size < 1 {
		size = 1
	}

	p := &Pool{
		available:   make(chan *Worker, size),
		phpBin:      phpBin,
		bridge:      bridgePath,
		evalTimeout: defaultEvalTimeout,
	}

	for i := 0; i < size; i++ {
		w, err := NewWorker(phpBin, bridgePath)
		if err != nil {
			p.Close()
			return nil, fmt.Errorf("创建 worker %d 失败: %w", i, err)
		}
		p.workers = append(p.workers, w)
		p.available <- w
	}

	return p, nil
}

// Eval 分配空闲 worker 执行求值，全忙则阻塞等待
//
// worker 出错时自动重建（修复毒丸问题）：关闭旧 worker，创建新 worker 放回池中。
// 重建失败时放回死 worker 占位（避免 channel 永久阻塞），返回错误。
func (p *Pool) Eval(req *EvalRequest) (*EvalResponse, error) {
	w := <-p.available

	resp, err := w.Eval(req, p.evalTimeout)
	if err != nil {
		// worker 出错，尝试重建
		w.Close()
		newW, newErr := NewWorker(p.phpBin, p.bridge)
		if newErr != nil {
			// 重建失败：放回死 worker 占位，返回原始错误
			p.available <- w
			return nil, fmt.Errorf("求值失败且 worker 重建也失败: %w", err)
		}
		// 替换 workers 列表中的旧 worker
		p.mu.Lock()
		for i, oldW := range p.workers {
			if oldW == w {
				p.workers[i] = newW
				break
			}
		}
		p.mu.Unlock()
		p.available <- newW
		return nil, fmt.Errorf("worker 出错已重建，本次求值失败: %w", err)
	}

	p.available <- w
	return resp, nil
}

// Close 关闭所有 worker
func (p *Pool) Close() error {
	p.mu.Lock()
	defer p.mu.Unlock()

	var firstErr error
	for _, w := range p.workers {
		if err := w.Close(); err != nil && firstErr == nil {
			firstErr = err
		}
	}
	return firstErr
}

// Size 返回池大小
func (p *Pool) Size() int {
	return len(p.workers)
}
