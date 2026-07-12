// internal/flow/types.go
package flow

// Snapshot 流程 DAG 快照，对应 PHP FlowSnapshotService::build 的输出
type Snapshot struct {
	FlowID  int               `json:"flow_id"`
	Name    string            `json:"name"`
	RunMode int               `json:"run_mode"`
	Nodes   map[string]Node   `json:"nodes"`
	Edges   map[string][]Edge `json:"edges"`
	Start   string            `json:"start"`
}

// Node 真实节点
type Node struct {
	NodeNo       string                 `json:"node_no"`
	AppAlias     string                 `json:"app_alias"`
	LocalHandler string                 `json:"local_handler"` // Go 任务类型，如 browser.screenshot
	FlowType     int                    `json:"flow_type"`     // 1=项目级(逐item) 2=实例级(整批)
	CodeFields   []string               `json:"code_fields"`   // 含 type:code 的字段名
	FormData     map[string]interface{} `json:"form_data"`
}

// Edge 出边（含连线代码）
type Edge struct {
	To   string `json:"to"`
	Code string `json:"code"`
}
