// internal/phpbridge/worker_test.go
package phpbridge

import (
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"sync"
	"testing"
	"time"
)

// findPHPBin 查找系统 PHP（测试环境用，生产环境用捆绑 PHP）
func findPHPBin(t *testing.T) string {
	for _, name := range []string{"php", "php.exe"} {
		if path, err := exec.LookPath(name); err == nil {
			return path
		}
	}
	t.Skip("系统未安装 PHP，跳过桥接测试")
	return ""
}

func bridgePath(t *testing.T) string {
	wd, err := os.Getwd()
	if err != nil {
		t.Fatal(err)
	}
	p := filepath.Join(wd, "bridge.php")
	if _, err := os.Stat(p); err != nil {
		t.Skipf("bridge.php 不存在: %s", p)
	}
	return p
}

func TestWorker_BasicEval(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	w, err := NewWorker(phpBin, bridge)
	if err != nil {
		t.Fatal(err)
	}
	defer w.Close()

	resp, err := w.Eval(&EvalRequest{
		ID:   "t1",
		Code: `<?php return 1+1;`,
	}, 10*time.Second)
	if err != nil {
		t.Fatal(err)
	}
	if !resp.Success || resp.Data != "2" {
		t.Errorf("期望 success=true data=2，实际 success=%v data=%s err=%s", resp.Success, resp.Data, resp.Error)
	}
}

func TestWorker_MultiStatement(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	w, err := NewWorker(phpBin, bridge)
	if err != nil {
		t.Fatal(err)
	}
	defer w.Close()

	resp, err := w.Eval(&EvalRequest{
		ID:   "t2",
		Code: `<?php $a=3; $b=5; return $a+$b;`,
	}, 10*time.Second)
	if err != nil {
		t.Fatal(err)
	}
	if !resp.Success || resp.Data != "8" {
		t.Errorf("期望 data=8，实际 data=%s", resp.Data)
	}
}

func TestWorker_SerializeError(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	w, err := NewWorker(phpBin, bridge)
	if err != nil {
		t.Fatal(err)
	}
	defer w.Close()

	resp, err := w.Eval(&EvalRequest{
		ID:   "t3",
		Code: `<?php syntax error here`,
	}, 10*time.Second)
	if err != nil {
		t.Fatal(err)
	}
	if resp.Success {
		t.Errorf("期望 success=false，实际 success=true")
	}
	if resp.Error == "" {
		t.Errorf("期望 error 非空")
	}
}

func TestWorker_RepeatedEval(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	w, err := NewWorker(phpBin, bridge)
	if err != nil {
		t.Fatal(err)
	}
	defer w.Close()

	for i := 0; i < 5; i++ {
		resp, err := w.Eval(&EvalRequest{
			ID:   fmt.Sprintf("r%d", i),
			Code: fmt.Sprintf(`<?php return %d;`, i*10),
		}, 10*time.Second)
		if err != nil {
			t.Fatalf("第 %d 次求值失败: %v", i, err)
		}
		if !resp.Success || resp.Data != fmt.Sprintf("%d", i*10) {
			t.Errorf("第 %d 次期望 data=%d，实际 data=%s", i, i*10, resp.Data)
		}
	}
}

func TestWorker_EvalAfterClose(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	w, err := NewWorker(phpBin, bridge)
	if err != nil {
		t.Fatal(err)
	}
	w.Close()

	_, err = w.Eval(&EvalRequest{ID: "after", Code: `<?php return 1;`}, 10*time.Second)
	if err == nil {
		t.Errorf("Close 后 Eval 应返回错误")
	}
}

func TestWorker_ConcurrentEval(t *testing.T) {
	phpBin := findPHPBin(t)
	bridge := bridgePath(t)

	w, err := NewWorker(phpBin, bridge)
	if err != nil {
		t.Fatal(err)
	}
	defer w.Close()

	var wg sync.WaitGroup
	for g := 0; g < 2; g++ {
		wg.Add(1)
		go func(gid int) {
			defer wg.Done()
			for i := 0; i < 10; i++ {
				resp, err := w.Eval(&EvalRequest{
					ID:   fmt.Sprintf("g%d-i%d", gid, i),
					Code: fmt.Sprintf(`<?php return %d;`, i),
				}, 10*time.Second)
				if err != nil {
					t.Errorf("g%d-i%d 失败: %v", gid, i, err)
					return
				}
				if !resp.Success || resp.Data != fmt.Sprintf("%d", i) {
					t.Errorf("g%d-i%d 期望 data=%d，实际=%s", gid, i, i, resp.Data)
				}
			}
		}(g)
	}
	wg.Wait()
}
