<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowCode;
use App\Apps\CmsproFlow\Models\NodeApp;

/**
 * 流程快照服务
 *
 * 将流程导出为桌面端客户端可执行的 DAG JSON 快照。
 * 结构对齐 ExecutionEngine::parseGraph 的图模型：真实节点表 + 出边邻接表（含连线代码）+ 起点。
 * 客户端拉取后覆盖本地缓存，离线执行，直到下次下发覆盖。
 */
class FlowSnapshotService
{
    /**
     * 构建流程快照
     *
     * @param int $flowId 流程ID
     * @return array{flow_id:int, name:string, run_mode:int, nodes:array, edges:array, start:?string}
     */
    public function build(int $flowId): array
    {
        $flow = Flow::findOrFail($flowId);
        $nodes = $flow->nodes()->orderBy('id')->get();

        // 预载节点应用的 local_handler 映射（alias => local_handler）
        $localHandlerMap = NodeApp::query()
            ->pluck('local_handler', 'alias')
            ->toArray();

        // 预载节点应用元数据：flow_type 默认值 + 含 type:code 的字段名列表
        $metaMap = [];
        $allApps = NodeApp::query()->select(['alias', 'config'])->get();
        foreach ($allApps as $app) {
            $cfg = (array) $app->config;
            $fields = $cfg['fields'] ?? [];
            $flowType = 2; // 默认实例级
            $codeFields = [];
            foreach ($fields as $f) {
                if (($f['name'] ?? '') === 'flow_type') {
                    $flowType = (int) ($f['default'] ?? 2);
                }
                if (($f['type'] ?? '') === 'code') {
                    $codeFields[] = $f['name'] ?? '';
                }
            }
            $metaMap[$app->alias] = [
                'flow_type' => $flowType,
                'code_fields' => $codeFields,
            ];
        }

        $realNodes = [];
        $lines = [];
        foreach ($nodes as $node) {
            if ($node->node_no === '0') {
                $lines[] = $node;
            } else {
                $realNodes[$node->node_no] = [
                    'node_no' => (string) $node->node_no,
                    'app_alias' => (string) $node->app_alias,
                    'local_handler' => $localHandlerMap[$node->app_alias] ?? '',
                    'flow_type' => $metaMap[$node->app_alias]['flow_type'] ?? 2,
                    'code_fields' => $metaMap[$node->app_alias]['code_fields'] ?? [],
                    'form_data' => $node->form_data ?? [],
                ];
            }
        }

        // 加载连线代码 [input_id->output_id => content]
        $lineCodes = [];
        $codes = FlowCode::where('flow_id', $flow->id)
            ->where('type', FlowCode::TYPE_LINE)
            ->get();
        foreach ($codes as $code) {
            $lineCodes[$code->input_id . '->' . $code->output_id] = $code->content;
        }

        // 构建出边邻接表（保序，含连线代码）
        $edges = [];
        foreach ($lines as $line) {
            $from = $line->input_id;
            $to = $line->output_id;
            $edges[$from][] = [
                'to' => $to,
                'code' => $lineCodes[$from . '->' . $to] ?? '',
            ];
        }

        // 定位起点：优先 flow_start，其次入度为 0 的节点
        $start = null;
        foreach ($realNodes as $no => $n) {
            if ($n['app_alias'] === 'flow_start') {
                $start = $no;
                break;
            }
        }
        if ($start === null) {
            $hasInput = [];
            foreach ($lines as $line) {
                $hasInput[$line->output_id] = true;
            }
            foreach ($realNodes as $no => $n) {
                if (!isset($hasInput[$no])) {
                    $start = $no;
                    break;
                }
            }
        }

        return [
            'flow_id' => $flow->id,
            'name' => $flow->name,
            'run_mode' => $flow->run_mode,
            'nodes' => $realNodes,
            'edges' => $edges,
            'start' => $start,
        ];
    }
}
