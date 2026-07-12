// internal/flow/engine_test.go
package flow

import (
	"context"
	"testing"

	"cmspro-flow-client/internal/task"
)

func TestRouteNextSingleEdgeGoesDirectly(t *testing.T) {
	edges := map[string][]Edge{"n1": {{To: "n2", Code: ""}}}
	next := routeNext(edges, "n1", map[string]interface{}{})
	if next != "n2" {
		t.Fatalf("单出边应直连 n2，实际 %q", next)
	}
}

func TestRouteNextNoEdgeReturnsEmpty(t *testing.T) {
	next := routeNext(map[string][]Edge{}, "n1", map[string]interface{}{})
	if next != "" {
		t.Fatalf("无出边应返回空，实际 %q", next)
	}
}

func TestRouteNextMultiEdgeFallsBackToDefault(t *testing.T) {
	// 两条出边：一条有代码（占位实现恒不通过），一条无代码（默认），应走默认
	edges := map[string][]Edge{
		"n1": {
			{To: "nA", Code: "return false;"},
			{To: "nB", Code: ""},
		},
	}
	next := routeNext(edges, "n1", map[string]interface{}{})
	if next != "nB" {
		t.Fatalf("多出边无匹配应走默认 nB，实际 %q", next)
	}
}

func TestExecute_InstanceLevelFlowType(t *testing.T) {
	snap := &Snapshot{
		Start: "1",
		Nodes: map[string]Node{
			"1": {NodeNo: "1", AppAlias: "flow_start", FlowType: 2},
			"2": {NodeNo: "2", AppAlias: "flow_end", FlowType: 2},
		},
		Edges: map[string][]Edge{
			"1": {{To: "2"}},
		},
	}
	res := Execute(snap)
	if !res.Success {
		t.Errorf("实例级流程应成功，错误: %s", res.Error)
	}
}

func TestExecute_CodeFieldsNodeFailsWithoutEvaluator(t *testing.T) {
	// 确保 PHP 求值器为 nil（测试环境）
	task.SetPHPEvaluator(nil)
	snap := &Snapshot{
		Start: "1",
		Nodes: map[string]Node{
			"1": {NodeNo: "1", AppAlias: "flow_code", FlowType: 2, CodeFields: []string{"code"}, FormData: map[string]interface{}{"code": "<?php return 1;"}},
			"2": {NodeNo: "2", AppAlias: "flow_end", FlowType: 2},
		},
		Edges: map[string][]Edge{
			"1": {{To: "2"}},
		},
	}
	res := Execute(snap)
	// 无 PHP 求值器时，flow_code 节点应失败（不 panic）
	if res.Success {
		t.Errorf("无 PHP 求值器时 flow_code 节点应失败")
	}
}

func TestExecute_NoHandlerNodeFails(t *testing.T) {
	snap := &Snapshot{
		Start: "1",
		Nodes: map[string]Node{
			"1": {NodeNo: "1", AppAlias: "unknown_app", FlowType: 2, LocalHandler: "nonexistent.handler"},
		},
		Edges: map[string][]Edge{},
	}
	res := Execute(snap)
	if res.Success {
		t.Errorf("未注册的处理器应导致失败")
	}
}

// echoItems 记录逐 item 执行时收到的每个 item（用于验证逐项执行）
var echoItems []interface{}

type echoHandler struct{}

func (h *echoHandler) Execute(ctx context.Context, params map[string]interface{}) (*task.TaskResult, error) {
	item := params["_current_item"]
	echoItems = append(echoItems, item)
	return &task.TaskResult{Success: true, Data: item}, nil
}

type producerHandler struct{}

func (h *producerHandler) Execute(ctx context.Context, params map[string]interface{}) (*task.TaskResult, error) {
	return &task.TaskResult{
		Success: true,
		Data: map[string]interface{}{
			"items": []interface{}{"a", "b", "c"},
		},
	}, nil
}

func TestExecute_PerItemAggregation(t *testing.T) {
	echoItems = nil
	task.Register("test.producer", &producerHandler{})
	task.Register("test.echo", &echoHandler{})

	snap := &Snapshot{
		Start: "1",
		Nodes: map[string]Node{
			"1": {NodeNo: "1", AppAlias: "producer", FlowType: 2, LocalHandler: "test.producer"},
			"2": {NodeNo: "2", AppAlias: "echo", FlowType: 1, LocalHandler: "test.echo"},
		},
		Edges: map[string][]Edge{
			"1": {{To: "2"}},
		},
	}
	res := Execute(snap)
	if !res.Success {
		t.Fatalf("流程应成功: %s", res.Error)
	}
	if len(echoItems) != 3 {
		t.Errorf("期望 echo 节点执行 3 次（逐 item），实际 %d 次", len(echoItems))
	}
	expected := []string{"a", "b", "c"}
	for i, exp := range expected {
		if i >= len(echoItems) || echoItems[i] != exp {
			t.Errorf("第 %d 项期望 %s，实际 %v", i, exp, echoItems[i])
		}
	}
}

// stubLineEvaluator 连线代码求值器桩（鸭子类型满足 task.phpEvaluator 接口）
type stubLineEvaluator struct {
	returnTrue bool
}

func (s *stubLineEvaluator) Eval(req *task.PHPEvalRequest) (*task.PHPEvalResponse, error) {
	if s.returnTrue {
		return &task.PHPEvalResponse{Success: true, Data: "true"}, nil
	}
	return &task.PHPEvalResponse{Success: true, Data: "false"}, nil
}

func TestEvaluateLineCode_WithStubEvaluator(t *testing.T) {
	ev := &stubLineEvaluator{returnTrue: true}
	task.SetPHPEvaluator(ev)
	defer task.SetPHPEvaluator(nil)

	if !evaluateLineCode("return true;", map[string]interface{}{}) {
		t.Errorf("求值器返回 true 时应走该连线")
	}

	ev.returnTrue = false
	if evaluateLineCode("return false;", map[string]interface{}{}) {
		t.Errorf("求值器返回 false 时不应走该连线")
	}
}
