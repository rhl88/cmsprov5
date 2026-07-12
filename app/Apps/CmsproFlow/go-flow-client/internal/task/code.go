// internal/task/code.go
package task

import (
	"context"
	"fmt"
	"strings"
)

// phpEvaluator PHP 求值器接口（由 phpbridge.Pool 实现）
type phpEvaluator interface {
	Eval(req *PHPEvalRequest) (*PHPEvalResponse, error)
}

// PHPEvalRequest PHP 求值请求（与 phpbridge.EvalRequest 一致，避免循环依赖）
type PHPEvalRequest struct {
	ID       string                 `json:"id"`
	Code     string                 `json:"code"`
	Context  map[string]interface{} `json:"context"`
	FormData map[string]interface{} `json:"form_data"`
}

// PHPEvalResponse PHP 求值响应
type PHPEvalResponse struct {
	ID      string `json:"id"`
	Success bool   `json:"success"`
	Data    string `json:"data"`
	Error   string `json:"error"`
}

// evaluator 全局 PHP 求值器，由 main 注入
var evaluator phpEvaluator

// SetPHPEvaluator 注入 PHP 求值器
func SetPHPEvaluator(e phpEvaluator) {
	evaluator = e
}

// GetPHPEvaluator 获取已注入的 PHP 求值器
func GetPHPEvaluator() phpEvaluator {
	return evaluator
}

// FlowCodeHandler 执行代码节点处理器
//
// 从 form_data 中读取所有 code_fields 字段，拼接为完整 PHP 代码，
// 通过 PHP 桥接层执行。支持动态 code 字段（任意含 type:code 的节点）。
type FlowCodeHandler struct{}

func (h *FlowCodeHandler) Execute(ctx context.Context, params map[string]interface{}) (*TaskResult, error) {
	if evaluator == nil {
		return nil, fmt.Errorf("PHP 求值器未初始化")
	}

	// 收集所有 code 字段（node.CodeFields 由引擎注入 params["_code_fields"]）
	codeFieldsRaw, _ := params["_code_fields"].([]string)
	if len(codeFieldsRaw) == 0 {
		return nil, fmt.Errorf("节点无 code 字段")
	}

	// 拼接所有 code 字段内容
	var codeParts []string
	for _, fieldName := range codeFieldsRaw {
		if code, ok := params[fieldName].(string); ok && strings.TrimSpace(code) != "" {
			codeParts = append(codeParts, code)
		}
	}
	if len(codeParts) == 0 {
		return nil, fmt.Errorf("所有 code 字段均为空")
	}
	fullCode := strings.Join(codeParts, "\n")

	// 构建上下文（上游输出）
	flowOutputs, _ := params["_flow_outputs"].(map[string]interface{})
	currentItem, _ := params["_current_item"].(map[string]interface{})
	phpCtx := map[string]interface{}{
		"outputs":      flowOutputs,
		"current_item": currentItem,
	}

	// 构造干净的 formData，过滤掉以 _ 开头的内部字段
	formData := make(map[string]interface{})
	for k, v := range params {
		if !strings.HasPrefix(k, "_") {
			formData[k] = v
		}
	}

	req := &PHPEvalRequest{
		ID:       "node_" + fmt.Sprintf("%v", params["_node_no"]),
		Code:     fullCode,
		Context:  phpCtx,
		FormData: formData,
	}

	resp, err := evaluator.Eval(req)
	if err != nil {
		return nil, fmt.Errorf("PHP 求值失败: %w", err)
	}
	if !resp.Success {
		return &TaskResult{
			Success: false,
			Error:   resp.Error,
		}, nil
	}

	return &TaskResult{
		Success: true,
		Data:    resp.Data,
	}, nil
}

func init() {
	Register("flow_code", &FlowCodeHandler{})
}
