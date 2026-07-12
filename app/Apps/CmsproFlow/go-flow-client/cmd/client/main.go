// cmd/client/main.go
package main

import (
	"flag"
	"fmt"
	"log"
	"os"
	"os/exec"
	"path/filepath"
	"runtime"
	"time"

	"cmspro-flow-client/internal/extension"
	"cmspro-flow-client/internal/flow"
	"cmspro-flow-client/internal/panel"
	"cmspro-flow-client/internal/phpbridge"
	"cmspro-flow-client/internal/reporter"
	"cmspro-flow-client/internal/task"
)

func main() {
	daemon := flag.Bool("daemon", false, "无人值守后台模式，不自动打开浏览器")
	server := flag.String("server", "", "CmsPro 服务器地址，如 https://cms.example.com")
	token := flag.String("token", "", "用户鉴权 Token")
	flowID := flag.Int("flow", 0, "要执行的流程ID")
	cacheDir := flag.String("cache", "cache", "本地缓存目录")
	panelAddr := flag.String("panel", "127.0.0.1:9600", "监控面板监听地址")
	phpWorkers := flag.Int("php-workers", 0, "PHP 进程池大小（0=自动计算）")
	phpBin := flag.String("php-bin", "", "PHP 可执行文件路径（空=使用捆绑 php/php.exe）")
	flag.Parse()

	// 注入浏览器拓展管理器，激活 browser.* 任务处理器
	task.SetExtensionManager(extension.NewManager())

	// 初始化 PHP 桥接进程池，为代码执行节点提供求值能力
	bin := *phpBin
	if bin == "" {
		bin = findBundledPHP()
	}
	workers := *phpWorkers
	if workers <= 0 {
		workers = autoPHPWorkers()
	}

	if bin != "" {
		// 将嵌入的 bridge.php 写到临时文件，供 PHP 进程读取
		tmpBridge, err := os.CreateTemp("", "flow-bridge-*.php")
		if err != nil {
			log.Printf("创建 bridge.php 临时文件失败（代码执行节点将不可用）: %v", err)
		} else {
			if _, err := tmpBridge.WriteString(phpbridge.BridgeScript); err != nil {
				log.Printf("写入 bridge.php 临时文件失败: %v", err)
				tmpBridge.Close()
				os.Remove(tmpBridge.Name())
			} else {
				tmpBridge.Close()
				bridgePath := tmpBridge.Name()
				defer os.Remove(bridgePath)

				pool, err := phpbridge.NewPool(bin, bridgePath, workers)
				if err != nil {
					log.Printf("PHP 进程池初始化失败（代码执行节点将不可用）: %v", err)
				} else {
					task.SetPHPEvaluator(&phpEvalAdapter{p: pool})
					log.Printf("PHP 进程池已启动，size=%d, bin=%s", workers, bin)
					defer pool.Close()
				}
			}
		}
	} else {
		log.Println("未找到 PHP 运行时（代码执行节点将不可用）")
	}

	cache := flow.NewCache(*cacheDir)
	pnl := panel.New(cache, *panelAddr)

	// 面板后台常驻
	go func() {
		if err := pnl.Start(); err != nil {
			fmt.Printf("面板启动失败: %v\n", err)
		}
	}()

	// 形态一：有人值守，自动打开浏览器；形态二：--daemon 不开
	if !*daemon {
		openBrowser("http://" + *panelAddr)
	}

	// 若指定了流程与服务器，执行一次拉取+执行+回传
	if *flowID > 0 && *server != "" {
		runOnce(cache, pnl, *server, *token, *flowID)
	}

	// 常驻（形态二后台保持运行，等待后续调度/触发扩展）
	select {}
}

func runOnce(cache *flow.Cache, pnl *panel.Panel, server, token string, flowID int) {
	rc := reporter.New(server, token, nil)
	snap, err := rc.Pull(flowID)
	if err != nil {
		fmt.Printf("拉取快照失败: %v\n", err)
		return
	}
	_ = cache.Save(snap)

	start := time.Now()
	res := flow.Execute(snap)
	dur := int(time.Since(start).Milliseconds())

	pnl.AddRecord(panel.RunRecord{
		FlowID: flowID, Success: res.Success,
		Output: res.Output, Error: res.Error, Duration: dur,
	})
	if err := rc.Report(flowID, res, dur); err != nil {
		fmt.Printf("回传结果失败: %v\n", err)
	}
}

// openBrowser 跨平台打开浏览器
func openBrowser(url string) {
	var cmd string
	var args []string
	switch runtime.GOOS {
	case "windows":
		cmd, args = "cmd", []string{"/c", "start", url}
	case "darwin":
		cmd, args = "open", []string{url}
	default:
		cmd, args = "xdg-open", []string{url}
	}
	_ = exec.Command(cmd, args...).Start()
}

// phpEvalAdapter 将 phpbridge.Pool 适配为 task.phpEvaluator 接口
//
// phpbridge.Pool.Eval 接收 *phpbridge.EvalRequest，而 task.phpEvaluator 接口
// 要求 Eval(*task.PHPEvalRequest)。两者类型不同（分属不同包），Pool 不直接
// 满足接口，需在 main 包做类型转换。
type phpEvalAdapter struct {
	p *phpbridge.Pool
}

func (a *phpEvalAdapter) Eval(req *task.PHPEvalRequest) (*task.PHPEvalResponse, error) {
	resp, err := a.p.Eval(&phpbridge.EvalRequest{
		ID:       req.ID,
		Code:     req.Code,
		Context:  req.Context,
		FormData: req.FormData,
	})
	if err != nil {
		return nil, err
	}
	return &task.PHPEvalResponse{
		ID:      resp.ID,
		Success: resp.Success,
		Data:    resp.Data,
		Error:   resp.Error,
	}, nil
}

// findBundledPHP 查找捆绑的 PHP 可执行文件
//
// 优先查找客户端目录下的 php/php.exe（Windows）或 php/php（Linux），
// 回退到系统 PATH 中的 php。
func findBundledPHP() string {
	candidates := []string{"php/php.exe", "php/php"}
	dir := appDir()
	for _, c := range candidates {
		p := filepath.Join(dir, c)
		if _, err := os.Stat(p); err == nil {
			return p
		}
	}
	if p, err := exec.LookPath("php"); err == nil {
		return p
	}
	return ""
}

// autoPHPWorkers 动态计算 PHP 进程池大小
//
// 取 CPU 核数的一半，下限 2，上限 12，兼顾并发与资源占用。
func autoPHPWorkers() int {
	cpu := runtime.NumCPU()
	n := cpu / 2
	if n < 2 {
		n = 2
	}
	if n > 12 {
		n = 12
	}
	return n
}

// appDir 返回客户端可执行文件所在目录
func appDir() string {
	exe, err := os.Executable()
	if err != nil {
		return "."
	}
	return filepath.Dir(exe)
}
