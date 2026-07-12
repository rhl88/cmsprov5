// internal/flow/engine.go
package flow

import (
	"context"
	"fmt"

	"cmspro-flow-client/internal/task"
)

const defaultMaxIterations = 100

// ExecResult 单次流程执行结果
type ExecResult struct {
	Success bool
	Output  string
	Error   string
}

// Execute 按 DAG 快照顺序执行流程
//
// 支持两种执行粒度：
// - FlowType=1（项目级）：节点对每个 item 分别执行
// - FlowType=2（实例级）：节点整批执行一次（默认）
//
// 含 CodeFields 的节点走 PHP 桥接层执行代码，其余走原生 Go 处理器。
func Execute(snap *Snapshot) *ExecResult {
	res := &ExecResult{Success: true}
	if snap.Start == "" {
		res.Success = false
		res.Error = "流程无起点"
		return res
	}

	ctx := map[string]interface{}{
		"outputs": map[string]interface{}{},
		"items":   []interface{}{},
	}

	current := snap.Start
	iterations := 0
	var outputs []string
	var errs []string

	for current != "" {
		node, ok := snap.Nodes[current]
		if !ok {
			break
		}
		iterations++
		if iterations > defaultMaxIterations {
			errs = append(errs, fmt.Sprintf("达到最大执行次数 %d，疑似死循环，已终止", defaultMaxIterations))
			break
		}

		// 无 local_handler 且无 code_fields：跳过
		if node.LocalHandler == "" && len(node.CodeFields) == 0 {
			outputs = append(outputs, fmt.Sprintf("[跳过] 节点 %s 无桌面端任务", node.AppAlias))
			current = routeNext(snap.Edges, current, ctx)
			continue
		}

		result, err := executeNode(node, ctx)
		if err != nil {
			errs = append(errs, fmt.Sprintf("节点 %s 执行异常：%s", node.AppAlias, err.Error()))
			outputs = append(outputs, fmt.Sprintf("[异常] 节点 %s：%s", node.AppAlias, err.Error()))
			break
		}
		if result != nil && !result.Success {
			errs = append(errs, fmt.Sprintf("节点 %s 执行失败：%s", node.AppAlias, result.Error))
			outputs = append(outputs, fmt.Sprintf("[失败] 节点 %s：%s", node.AppAlias, result.Error))
			break
		}

		outputs = append(outputs, fmt.Sprintf("[成功] 节点 %s", node.AppAlias))
		if result != nil {
			if m, ok := ctx["outputs"].(map[string]interface{}); ok {
				m[node.NodeNo] = result.Data
			}
			// 若结果含 items，更新上下文 items 供下游逐 item 节点使用
			if dataMap, ok := result.Data.(map[string]interface{}); ok {
				if items, exists := dataMap["items"]; exists {
					ctx["items"] = items
				}
			}
		}

		current = routeNext(snap.Edges, current, ctx)
	}

	res.Success = len(errs) == 0
	res.Output = joinLines(outputs)
	res.Error = joinLines(errs)
	return res
}

// executeNode 执行单个节点，按 flow_type 决定逐 item 或整批
func executeNode(node Node, ctx map[string]interface{}) (*task.TaskResult, error) {
	params := injectFlowContext(node, ctx)

	handler := selectHandler(node)
	if handler == nil {
		return nil, fmt.Errorf("节点 %s 未找到处理器（local_handler=%s, code_fields=%v）", node.AppAlias, node.LocalHandler, node.CodeFields)
	}

	// flow_type=1（项目级）：逐 item 执行
	if node.FlowType == 1 {
		items, _ := ctx["items"].([]interface{})
		if len(items) > 0 {
			return executePerItem(handler, params, items)
		}
	}

	// flow_type=2 或无 items：执行一次
	return handler.Execute(context.Background(), params)
}

// selectHandler 选择处理器：含 code_fields 走 flow_code，否则走 local_handler
func selectHandler(node Node) task.Handler {
	if len(node.CodeFields) > 0 {
		h, _ := task.GetHandler("flow_code")
		return h
	}
	h, _ := task.GetHandler(node.LocalHandler)
	return h
}

// executePerItem 逐 item 执行 handler，汇总结果为 {items: [...]}
func executePerItem(handler task.Handler, params map[string]interface{}, items []interface{}) (*task.TaskResult, error) {
	var results []interface{}
	for _, item := range items {
		params["_current_item"] = item
		r, err := handler.Execute(context.Background(), params)
		if err != nil {
			return nil, fmt.Errorf("处理 item 失败: %w", err)
		}
		if r != nil && !r.Success {
			return r, nil
		}
		if r != nil {
			results = append(results, r.Data)
		}
	}
	return &task.TaskResult{Success: true, Data: map[string]interface{}{"items": results}}, nil
}

// injectFlowContext 将流程上下文注入节点 params
//
// 浅拷贝 node.FormData 顶层到新 map，避免写入 5 个内部 _ 字段时污染原始 FormData 顶层，
// 防止同一 snap 被二次 Execute 或并发执行时出现状态串扰。
// 注意：仅浅拷贝顶层，嵌套 map/slice 仍共享引用。当前所有 handler 只读不写嵌套结构，无影响。
// _current_item 不在此注入（ctx 中无该键），仅由 executePerItem 循环内覆写。
func injectFlowContext(node Node, ctx map[string]interface{}) map[string]interface{} {
	params := make(map[string]interface{}, len(node.FormData)+5)
	for k, v := range node.FormData {
		params[k] = v
	}
	params["_flow_outputs"] = ctx["outputs"]
	params["_items"] = ctx["items"]
	params["_node_no"] = node.NodeNo
	params["_code_fields"] = node.CodeFields
	return params
}

// routeNext 连线路由：单出边直连；多出边按序求值连线代码，无匹配走默认（无代码）边
func routeNext(edges map[string][]Edge, current string, ctx map[string]interface{}) string {
	out := edges[current]
	if len(out) == 0 {
		return ""
	}
	if len(out) == 1 {
		return out[0].To
	}
	defaultTarget := ""
	for _, e := range out {
		if e.Code == "" {
			if defaultTarget == "" {
				defaultTarget = e.To
			}
			continue
		}
		if evaluateLineCode(e.Code, ctx) {
			return e.To
		}
	}
	return defaultTarget
}

// evaluateLineCode 连线代码求值（通过 PHP 桥接层）
//
// 支持任意 PHP 语句，最终 return 值决定分支走向：
//
//	return true;  → 走这条连线
//	return false; → 不走
//
// PHP 求值器未注入时返回 false（仅走默认边），保证无 PHP 环境下流程可确定性执行。
func evaluateLineCode(code string, ctx map[string]interface{}) bool {
	ev := task.GetPHPEvaluator()
	if ev == nil {
		return false
	}

	req := &task.PHPEvalRequest{
		ID:      "line_code",
		Code:    code,
		Context: ctx,
	}
	resp, err := ev.Eval(req)
	if err != nil || resp == nil {
		return false
	}
	return resp.Success && resp.Data == "true"
}

func joinLines(lines []string) string {
	out := ""
	for i, l := range lines {
		if i > 0 {
			out += "\n"
		}
		out += l
	}
	return out
}
