// internal/panel/server.go
package panel

import (
	"embed"
	"encoding/json"
	"fmt"
	"net/http"
	"sync"
	"time"

	"cmspro-flow-client/internal/flow"
)

//go:embed web/index.html
var webFS embed.FS

// RunRecord 一次运行记录
type RunRecord struct {
	FlowID   int    `json:"flow_id"`
	Success  bool   `json:"success"`
	Output   string `json:"output"`
	Error    string `json:"error"`
	At       string `json:"at"`
	Duration int    `json:"duration"`
}

// Panel 内嵌监控面板
type Panel struct {
	cache   *flow.Cache
	mu      sync.Mutex
	records []RunRecord
	addr    string
}

// New 创建面板
func New(cache *flow.Cache, addr string) *Panel {
	return &Panel{cache: cache, addr: addr}
}

// AddRecord 追加运行记录（供执行完成后调用）
func (p *Panel) AddRecord(r RunRecord) {
	p.mu.Lock()
	defer p.mu.Unlock()
	r.At = time.Now().Format("2006-01-02 15:04:05")
	p.records = append([]RunRecord{r}, p.records...)
	if len(p.records) > 100 {
		p.records = p.records[:100]
	}
}

// Start 启动面板 HTTP 服务
func (p *Panel) Start() error {
	mux := http.NewServeMux()
	mux.HandleFunc("/api/records", func(w http.ResponseWriter, r *http.Request) {
		p.mu.Lock()
		defer p.mu.Unlock()
		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(p.records)
	})
	mux.HandleFunc("/", func(w http.ResponseWriter, r *http.Request) {
		data, _ := webFS.ReadFile("web/index.html")
		w.Header().Set("Content-Type", "text/html; charset=utf-8")
		w.Write(data)
	})
	fmt.Printf("监控面板: http://%s\n", p.addr)
	return http.ListenAndServe(p.addr, mux)
}
