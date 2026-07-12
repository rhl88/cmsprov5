// internal/flow/cache.go
package flow

import (
	"encoding/json"
	"fmt"
	"os"
	"path/filepath"
)

// Cache 流程快照本地缓存，按 flow_id 落盘 JSON 文件，下发覆盖
type Cache struct {
	dir string
}

// NewCache 创建缓存，dir 为缓存目录
func NewCache(dir string) *Cache {
	return &Cache{dir: dir}
}

// Save 保存快照到本地（覆盖同 flow_id 旧缓存）
func (c *Cache) Save(snap *Snapshot) error {
	if err := os.MkdirAll(c.dir, 0755); err != nil {
		return fmt.Errorf("创建缓存目录失败: %w", err)
	}
	data, err := json.MarshalIndent(snap, "", "  ")
	if err != nil {
		return fmt.Errorf("序列化快照失败: %w", err)
	}
	path := c.path(snap.FlowID)
	if err := os.WriteFile(path, data, 0644); err != nil {
		return fmt.Errorf("写入快照失败: %w", err)
	}
	return nil
}

// Load 读取指定流程的本地快照
func (c *Cache) Load(flowID int) (*Snapshot, error) {
	data, err := os.ReadFile(c.path(flowID))
	if err != nil {
		return nil, fmt.Errorf("读取快照失败: %w", err)
	}
	var snap Snapshot
	if err := json.Unmarshal(data, &snap); err != nil {
		return nil, fmt.Errorf("解析快照失败: %w", err)
	}
	return &snap, nil
}

func (c *Cache) path(flowID int) string {
	return filepath.Join(c.dir, fmt.Sprintf("flow_%d.json", flowID))
}
