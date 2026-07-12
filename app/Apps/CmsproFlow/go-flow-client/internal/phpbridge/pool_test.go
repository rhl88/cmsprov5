// internal/phpbridge/pool_test.go
package phpbridge

import (
	"fmt"
	"sync"
	"testing"
)

func TestPool_BasicEval(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	pool, err := NewPool(phpBin, bridge, 2)
	if err != nil {
		t.Fatal(err)
	}
	defer pool.Close()

	if pool.Size() != 2 {
		t.Errorf("期望 Size=2，实际=%d", pool.Size())
	}

	resp, err := pool.Eval(&EvalRequest{
		ID:   "p1",
		Code: `<?php return "hello";`,
	})
	if err != nil {
		t.Fatal(err)
	}
	if !resp.Success || resp.Data != "hello" {
		t.Errorf("期望 data=hello，实际 data=%s", resp.Data)
	}
}

func TestPool_ConcurrentEval(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	pool, err := NewPool(phpBin, bridge, 3)
	if err != nil {
		t.Fatal(err)
	}
	defer pool.Close()

	var wg sync.WaitGroup
	for i := 0; i < 10; i++ {
		wg.Add(1)
		go func(idx int) {
			defer wg.Done()
			resp, err := pool.Eval(&EvalRequest{
				ID:   fmt.Sprintf("c%d", idx),
				Code: fmt.Sprintf(`<?php return %d*2;`, idx),
			})
			if err != nil {
				t.Errorf("并发 %d 失败: %v", idx, err)
				return
			}
			expected := fmt.Sprintf("%d", idx*2)
			if !resp.Success || resp.Data != expected {
				t.Errorf("并发 %d 期望 data=%s，实际=%s", idx, expected, resp.Data)
			}
		}(i)
	}
	wg.Wait()
}
