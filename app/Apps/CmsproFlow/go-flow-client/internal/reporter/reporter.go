// internal/reporter/reporter.go
package reporter

import (
	"bytes"
	"encoding/json"
	"fmt"
	"io"
	"net/http"

	"cmspro-flow-client/internal/flow"
)

// Client 与 CmsPro 服务器通信的客户端
type Client struct {
	baseURL string // 如 https://cms.example.com
	token   string // 用户鉴权 Token
	http    *http.Client
}

// New 创建通信客户端
func New(baseURL, token string, hc *http.Client) *Client {
	if hc == nil {
		hc = http.DefaultClient
	}
	return &Client{baseURL: baseURL, token: token, http: hc}
}

// Pull 拉取流程快照
func (c *Client) Pull(flowID int) (*flow.Snapshot, error) {
	url := fmt.Sprintf("%s/user/api/cmspro/flow/client/pull/%d", c.baseURL, flowID)
	req, _ := http.NewRequest(http.MethodGet, url, nil)
	req.Header.Set("Authorization", "Bearer "+c.token)

	resp, err := c.http.Do(req)
	if err != nil {
		return nil, fmt.Errorf("拉取快照请求失败: %w", err)
	}
	defer resp.Body.Close()
	body, _ := io.ReadAll(resp.Body)

	var wrap struct {
		Code int           `json:"code"`
		Msg  string        `json:"message"`
		Data flow.Snapshot `json:"data"`
	}
	if err := json.Unmarshal(body, &wrap); err != nil {
		return nil, fmt.Errorf("解析快照响应失败: %w", err)
	}
	if wrap.Code != 0 {
		return nil, fmt.Errorf("拉取快照被拒绝: %s", wrap.Msg)
	}
	return &wrap.Data, nil
}

// Report 回传执行结果
func (c *Client) Report(flowID int, res *flow.ExecResult, durationMs int) error {
	status := 1 // 对齐 FlowLog::STATUS_SUCCESS=1
	if !res.Success {
		status = 0 // 对齐 FlowLog::STATUS_FAILED=0
	}
	payload, _ := json.Marshal(map[string]interface{}{
		"status":   status,
		"output":   res.Output,
		"error":    res.Error,
		"duration": durationMs,
	})
	url := fmt.Sprintf("%s/user/api/cmspro/flow/client/report/%d", c.baseURL, flowID)
	req, _ := http.NewRequest(http.MethodPost, url, bytes.NewReader(payload))
	req.Header.Set("Authorization", "Bearer "+c.token)
	req.Header.Set("Content-Type", "application/json")

	resp, err := c.http.Do(req)
	if err != nil {
		return fmt.Errorf("回传结果失败: %w", err)
	}
	defer resp.Body.Close()
	return nil
}
