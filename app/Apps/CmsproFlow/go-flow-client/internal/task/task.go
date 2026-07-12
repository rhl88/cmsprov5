// internal/task/task.go
package task

import "context"

// TaskResult 任务执行结果（与 go-src task.TaskResult 字段一致，便于直接复用处理器实现）
type TaskResult struct {
	Success bool        `json:"success"`
	Data    interface{} `json:"data"`
	Error   string      `json:"error,omitempty"`
}

// TaskHandler 任务处理器接口
type TaskHandler interface {
	Execute(ctx context.Context, params map[string]interface{}) (*TaskResult, error)
}

// Result / Handler 为兼容别名，供 flow 引擎按统一命名引用
type Result = TaskResult
type Handler = TaskHandler

// registry 任务处理器注册表
var registry = map[string]TaskHandler{}

// Register 注册任务处理器（同名覆盖）
func Register(taskType string, handler TaskHandler) {
	registry[taskType] = handler
}

// GetHandler 获取任务处理器
func GetHandler(taskType string) (TaskHandler, bool) {
	h, ok := registry[taskType]
	return h, ok
}
