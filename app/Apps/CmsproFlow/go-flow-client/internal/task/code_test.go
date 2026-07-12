// internal/task/code_test.go
package task

import (
	"context"
	"errors"
	"strings"
	"testing"
)

// stubEvaluator 用于测试的 PHP 求值器桩
type stubEvaluator struct {
	resp    *PHPEvalResponse
	err     error
	lastReq *PHPEvalRequest
}

func (s *stubEvaluator) Eval(req *PHPEvalRequest) (*PHPEvalResponse, error) {
	s.lastReq = req
	if s.err != nil {
		return nil, s.err
	}
	return s.resp, nil
}

func TestFlowCodeHandler_EvaluatorNil(t *testing.T) {
	orig := evaluator
	evaluator = nil
	defer func() { evaluator = orig }()

	h := &FlowCodeHandler{}
	_, err := h.Execute(context.Background(), map[string]interface{}{
		"_code_fields": []string{"code"},
		"code":         "<?php return 1;",
	})
	if err == nil || !strings.Contains(err.Error(), "PHP 求值器未初始化") {
		t.Errorf("期望未初始化错误，实际: %v", err)
	}
}

func TestFlowCodeHandler_NoCodeFields(t *testing.T) {
	stub := &stubEvaluator{}
	evaluator = stub
	defer func() { evaluator = nil }()

	h := &FlowCodeHandler{}
	_, err := h.Execute(context.Background(), map[string]interface{}{})
	if err == nil || !strings.Contains(err.Error(), "节点无 code 字段") {
		t.Errorf("期望无 code 字段错误，实际: %v", err)
	}
}

func TestFlowCodeHandler_AllCodeEmpty(t *testing.T) {
	stub := &stubEvaluator{}
	evaluator = stub
	defer func() { evaluator = nil }()

	h := &FlowCodeHandler{}
	_, err := h.Execute(context.Background(), map[string]interface{}{
		"_code_fields": []string{"code"},
		"code":         "   ",
	})
	if err == nil || !strings.Contains(err.Error(), "所有 code 字段均为空") {
		t.Errorf("期望全空错误，实际: %v", err)
	}
}

func TestFlowCodeHandler_PercevalFailure(t *testing.T) {
	stub := &stubEvaluator{err: errors.New("管道断裂")}
	evaluator = stub
	defer func() { evaluator = nil }()

	h := &FlowCodeHandler{}
	_, err := h.Execute(context.Background(), map[string]interface{}{
		"_code_fields": []string{"code"},
		"code":         "<?php return 1;",
	})
	if err == nil || !strings.Contains(err.Error(), "PHP 求值失败") {
		t.Errorf("期望求值失败错误，实际: %v", err)
	}
}

func TestFlowCodeHandler_PHPReturnsError(t *testing.T) {
	stub := &stubEvaluator{resp: &PHPEvalResponse{Success: false, Error: "语法错误"}}
	evaluator = stub
	defer func() { evaluator = nil }()

	h := &FlowCodeHandler{}
	result, err := h.Execute(context.Background(), map[string]interface{}{
		"_code_fields": []string{"code"},
		"code":         "<?php bad",
	})
	if err != nil {
		t.Fatalf("不应返回 err: %v", err)
	}
	if result.Success {
		t.Errorf("期望 Success=false")
	}
	if !strings.Contains(result.Error, "语法错误") {
		t.Errorf("期望错误含语法错误，实际: %s", result.Error)
	}
}

func TestFlowCodeHandler_Success(t *testing.T) {
	stub := &stubEvaluator{resp: &PHPEvalResponse{Success: true, Data: "42"}}
	evaluator = stub
	defer func() { evaluator = nil }()

	h := &FlowCodeHandler{}
	result, err := h.Execute(context.Background(), map[string]interface{}{
		"_code_fields":  []string{"code"},
		"code":          "<?php return 42;",
		"_flow_outputs": map[string]interface{}{"n1": "data"},
		"_current_item": map[string]interface{}{"name": "a.pdf"},
		"_node_no":      "5",
	})
	if err != nil {
		t.Fatalf("不应失败: %v", err)
	}
	if !result.Success || result.Data != "42" {
		t.Errorf("期望 Success=true Data=42，实际: %v %s", result.Success, result.Data)
	}
	// 验证请求构造
	if stub.lastReq == nil {
		t.Fatal("lastReq 不应为空")
	}
	if stub.lastReq.ID != "node_5" {
		t.Errorf("期望 ID=node_5，实际: %s", stub.lastReq.ID)
	}
	if !strings.Contains(stub.lastReq.Code, "return 42") {
		t.Errorf("Code 应含 return 42，实际: %s", stub.lastReq.Code)
	}
}

func TestFlowCodeHandler_MultipleCodeFields(t *testing.T) {
	stub := &stubEvaluator{resp: &PHPEvalResponse{Success: true, Data: "ok"}}
	evaluator = stub
	defer func() { evaluator = nil }()

	h := &FlowCodeHandler{}
	_, err := h.Execute(context.Background(), map[string]interface{}{
		"_code_fields": []string{"code", "request_code", "extra"},
		"code":         "<?php echo 1;",
		"request_code": "<?php echo 2;",
		// extra 故意不填，验证跳过空字段
	})
	if err != nil {
		t.Fatalf("不应失败: %v", err)
	}
	// 验证拼接了两个非空字段
	if !strings.Contains(stub.lastReq.Code, "echo 1") || !strings.Contains(stub.lastReq.Code, "echo 2") {
		t.Errorf("Code 应含两个字段内容，实际: %s", stub.lastReq.Code)
	}
}
