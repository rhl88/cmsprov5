<?php

namespace App\Apps\CmsproFlow\Tests;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowNode;
use App\Apps\CmsproFlow\Models\NodeApp;
use App\Apps\CmsproFlow\Services\FlowSnapshotService;

/**
 * 流程快照服务单元测试
 *
 * 验证 FlowSnapshotService 将流程导出为桌面端可执行的 DAG JSON，
 * 结构对齐 ExecutionEngine::parseGraph 的图模型（节点 + 出边 + 起点）。
 */
class FlowSnapshotServiceTest extends FlowTestCase
{
    public function test_build_snapshot_contains_nodes_edges_and_start(): void
    {
        $flow = Flow::create([
            'type' => Flow::TYPE_FLOW,
            'run_mode' => Flow::RUN_MODE_WIN,
            'user_id' => 1,
            'name' => '测试流程',
            'status' => Flow::STATUS_ENABLED,
        ]);

        // 节点应用：桌面端截图节点，配置 local_handler
        NodeApp::create([
            'class_id' => 1,
            'name' => '截图',
            'alias' => 'screenshot',
            'handler' => ['windows'],
            'local_handler' => 'browser.screenshot',
            'status' => NodeApp::STATUS_ENABLED,
        ]);

        // 节点应用：起点，config 含 flow_type(default="2")，无 code 字段
        NodeApp::create([
            'class_id' => 1,
            'name' => '起点',
            'alias' => 'flow_start',
            'handler' => ['windows'],
            'local_handler' => '',
            'config' => [
                'fields' => [
                    ['name' => 'flow_type', 'type' => 'select', 'default' => '2', 'options' => []],
                    ['name' => 'remark', 'type' => 'textarea'],
                ],
                'inputs' => 0,
                'outputs' => 1,
            ],
            'status' => NodeApp::STATUS_ENABLED,
        ]);

        // 节点应用：执行代码，config 含 flow_type(default="1") 和 code(type=code)
        NodeApp::create([
            'class_id' => 1,
            'name' => '执行代码',
            'alias' => 'flow_code',
            'handler' => ['windows'],
            'local_handler' => 'php.code.run',
            'config' => [
                'fields' => [
                    ['name' => 'flow_type', 'type' => 'select', 'default' => '1', 'options' => []],
                    ['name' => 'code', 'type' => 'code', 'title' => '执行代码'],
                ],
                'inputs' => 1,
                'outputs' => 1,
            ],
            'status' => NodeApp::STATUS_ENABLED,
        ]);

        // 起点节点
        FlowNode::create([
            'flow_id' => $flow->id,
            'node_no' => 'n1',
            'app_alias' => 'flow_start',
            'form_data' => [],
            'position_x' => 0,
            'position_y' => 0,
        ]);
        // 截图节点
        FlowNode::create([
            'flow_id' => $flow->id,
            'node_no' => 'n2',
            'app_alias' => 'screenshot',
            'form_data' => ['url' => 'https://example.com'],
            'position_x' => 100,
            'position_y' => 0,
        ]);
        // 代码节点
        FlowNode::create([
            'flow_id' => $flow->id,
            'node_no' => 'n3',
            'app_alias' => 'flow_code',
            'form_data' => ['code' => 'echo 1;'],
            'position_x' => 200,
            'position_y' => 0,
        ]);
        // 连线 n1 -> n2（node_no = '0' 表示连线）
        FlowNode::create([
            'flow_id' => $flow->id,
            'node_no' => '0',
            'app_alias' => '',
            'input_id' => 'n1',
            'output_id' => 'n2',
        ]);
        // 连线 n2 -> n3
        FlowNode::create([
            'flow_id' => $flow->id,
            'node_no' => '0',
            'app_alias' => '',
            'input_id' => 'n2',
            'output_id' => 'n3',
        ]);

        $snapshot = app(FlowSnapshotService::class)->build($flow->id);

        $this->assertSame($flow->id, $snapshot['flow_id']);
        $this->assertSame('n1', $snapshot['start']);
        $this->assertArrayHasKey('n2', $snapshot['nodes']);
        $this->assertSame('browser.screenshot', $snapshot['nodes']['n2']['local_handler']);
        $this->assertSame(['url' => 'https://example.com'], $snapshot['nodes']['n2']['form_data']);
        $this->assertSame('n2', $snapshot['edges']['n1'][0]['to']);

        // flow_code 节点应有 flow_type=1 和 code_fields=['code']
        $codeNode = collect($snapshot['nodes'])->firstWhere('app_alias', 'flow_code');
        $this->assertNotNull($codeNode, '快照应包含 flow_code 节点');
        $this->assertEquals(1, $codeNode['flow_type'], 'flow_code 默认 flow_type=1');
        $this->assertContains('code', $codeNode['code_fields'], 'flow_code 的 code_fields 应含 code');

        // flow_start 节点应有 flow_type=2 且 code_fields 为空
        $startNode = collect($snapshot['nodes'])->firstWhere('app_alias', 'flow_start');
        $this->assertNotNull($startNode);
        $this->assertEquals(2, $startNode['flow_type']);
        $this->assertEmpty($startNode['code_fields']);
    }
}
