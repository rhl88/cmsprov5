// internal/flow/cache_test.go
package flow

import "testing"

func TestSaveAndLoadSnapshot(t *testing.T) {
	dir := t.TempDir()
	c := NewCache(dir)

	snap := &Snapshot{
		FlowID: 7, Name: "demo", RunMode: 2, Start: "n1",
		Nodes: map[string]Node{"n1": {NodeNo: "n1", AppAlias: "flow_start"}},
		Edges: map[string][]Edge{},
	}
	if err := c.Save(snap); err != nil {
		t.Fatalf("保存快照失败：%v", err)
	}

	loaded, err := c.Load(7)
	if err != nil {
		t.Fatalf("读取快照失败：%v", err)
	}
	if loaded.FlowID != 7 || loaded.Start != "n1" {
		t.Fatalf("读取快照内容不符：%+v", loaded)
	}
	// 不存在的流程应返回错误
	if _, err := c.Load(999); err == nil {
		t.Fatalf("不存在的流程应返回错误")
	}
}
