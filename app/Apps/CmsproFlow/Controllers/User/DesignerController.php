<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowCode;
use App\Apps\CmsproFlow\Models\FlowLog;
use App\Apps\CmsproFlow\Models\FlowNode;
use App\Apps\CmsproFlow\Models\FlowTraceStep;
use App\Apps\CmsproFlow\Models\NodeApp;
use App\Apps\CmsproFlow\Models\NodeAppClass;
use App\Apps\CmsproFlow\Services\ToolRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 用户端工作流：可视化流程设计器
 *
 * 基于 Drawflow.js 实现节点拖拽、连线、配置与代码编辑。
 * 数据结构：
 *  - FlowNode 中 node_no='0' 表示连线记录（input_id 源节点编号 → output_id 目标节点编号）
 *  - FlowCode 中 type='node' 关联 node_id（FlowNode 主键），type='line' 关联 input_id/output_id
 */
class DesignerController extends Controller
{
    /**
     * 设计器主页面
     */
    public function index(Request $request, int $flowId)
    {
        $userId = $request->user()->id;

        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        return view('cmspro.flow::user.designer.index', [
            'flow' => $flow,
        ]);
    }

    /**
     * 获取节点应用库（含分类，按启用状态过滤）
     *
     * 按当前流程的运行模式（run_mode）筛选节点应用的处理器支持：
     *  - 在线执行(1) → 仅显示 handler 含 online 的应用；「仅桌面端」（handler为空）节点隐藏
     *  - Win客户端(2) → 显示 handler 含 windows 或「仅桌面端」（handler为空）的应用
     *  - Linux客户端(3) → 显示 handler 含 linux 或「仅桌面端」（handler为空）的应用
     * handler 为空数组表示「仅桌面端」节点（如文件导入/导出/压缩等），
     * 仅在 Win/Linux 客户端模式下可用，在线模式隐藏，避免节点应用无法执行。
     */
    public function nodeApps(Request $request)
    {
        // 解析当前流程运行模式（用于筛选处理器支持）
        $runMode = null;
        $flowId = (int) $request->query('flow_id', 0);
        if ($flowId > 0) {
            $flow = Flow::where('id', $flowId)->where('user_id', $request->user()->id)->first();
            if ($flow) {
                $runMode = (int) $flow->run_mode;
            }
        }
        // run_mode → handler 支持标识映射
        $modeHandlerMap = [
            Flow::RUN_MODE_ONLINE => 'online',
            Flow::RUN_MODE_WIN => 'windows',
            Flow::RUN_MODE_LINUX => 'linux',
        ];
        $requiredHandler = $modeHandlerMap[$runMode] ?? null;
        // 桌面端模式（Win/Linux）：允许「仅桌面端」（handler为空）节点展示
        $allowEmptyHandler = in_array($runMode, [Flow::RUN_MODE_WIN, Flow::RUN_MODE_LINUX], true);

        $rawClasses = NodeAppClass::where('status', NodeAppClass::STATUS_ENABLED)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name']);

        // 树形排序：顶级分类在前，子分类紧跟其后
        $classes = collect();
        foreach ($rawClasses->where('parent_id', 0) as $root) {
            $classes->push($root);
            foreach ($rawClasses->where('parent_id', $root->id) as $child) {
                $classes->push($child);
            }
        }

        $apps = NodeApp::where('status', NodeApp::STATUS_ENABLED)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        // 按分类分组组装
        // port_type → node_type 映射（旧版 DeFlow 兼容）
        $typeMapping = [NodeApp::PORT_TYPE_IN => 'In', NodeApp::PORT_TYPE_OUT => 'Out', NodeApp::PORT_TYPE_ALL => 'All'];

        $grouped = [];
        foreach ($apps as $app) {
            // 处理器支持筛选
            if ($requiredHandler !== null) {
                $handlers = $app->handler ?: [];
                if (empty($handlers)) {
                    // 「仅桌面端」节点：仅 Win/Linux 模式展示，在线模式隐藏
                    if (!$allowEmptyHandler) {
                        continue;
                    }
                } elseif (!in_array($requiredHandler, $handlers, true)) {
                    // 已声明处理器但不含当前模式：隐藏
                    continue;
                }
            }

            $classId = $app->class_id;
            if (!isset($grouped[$classId])) {
                $grouped[$classId] = [];
            }
            // 注入 node_type 到 config 中，前端用于边框颜色等交互
            $config = $app->config ?: ['inputs' => 1, 'outputs' => 1, 'fields' => []];
            $config['node_type'] = $typeMapping[$app->port_type] ?? 'All';
            $app->config = $config;
            $grouped[$classId][] = $app;
        }

        $classes = $classes->map(function ($class) use ($grouped) {
            return [
                'id' => $class->id,
                'parent_id' => $class->parent_id,
                'name' => $class->name,
                'apps' => $grouped[$class->id] ?? [],
            ];
        });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $classes,
        ]);
    }

    /**
     * 获取可供 AI 节点调用的工具列表（Agent Runtime · 工具调用）
     *
     * 返回 ToolRegistry 已注册的工具，供设计器 AI 节点「可用工具」多选使用。
     */
    public function tools(Request $request)
    {
        // 工具名 → 中文标签映射（未命中则回退工具名本身）
        $labelMap = [
            'http_request' => 'HTTP 请求',
            'database_query' => '数据库查询',
            'app_call' => '应用调用',
            'ai_generate' => 'AI 生成',
        ];

        $registry = app(ToolRegistry::class);

        $data = [];
        foreach ($registry->all() as $tool) {
            $name = $tool->getName();
            $data[] = [
                'name' => $name,
                'label' => $labelMap[$name] ?? $name,
                'description' => $tool->getDescription(),
            ];
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * 获取流程设计数据（流程信息 + 节点 + 连线 + 代码）
     */
    public function getFlow(Request $request, int $flowId)
    {
        $userId = $request->user()->id;

        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();
        $allNodes = FlowNode::where('flow_id', $flowId)->orderBy('id')->get();
        $codes = FlowCode::where('flow_id', $flowId)->get();

        // 拆分节点与连线
        $nodes = [];
        $lines = [];
        foreach ($allNodes as $node) {
            if ($node->isLine()) {
                $lines[] = [
                    'id' => $node->id,
                    'input_id' => $node->input_id,
                    'output_id' => $node->output_id,
                    'is_code' => (int) $node->is_code,
                    'form_data' => $node->form_data,
                ];
            } else {
                $nodes[] = [
                    'id' => $node->id,
                    'node_no' => $node->node_no,
                    'app_id' => $node->app_id,
                    'app_alias' => $node->app_alias,
                    'form_data' => $node->form_data,
                    'position_x' => (int) $node->position_x,
                    'position_y' => (int) $node->position_y,
                    'is_code' => (int) $node->is_code,
                ];
            }
        }

        $codesList = $codes->map(function ($code) {
            return [
                'id' => $code->id,
                'node_id' => $code->node_id,
                'type' => $code->type,
                'input_id' => $code->input_id,
                'output_id' => $code->output_id,
                'content' => $code->content,
            ];
        });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'flow' => $flow,
                'nodes' => $nodes,
                'lines' => $lines,
                'codes' => $codesList,
            ],
        ]);
    }

    /**
     * 保存节点与连线（全量覆盖）
     *
     * 请求体：
     *   nodes: [{node_no, app_alias, app_id, form_data, position_x, position_y, is_code}]
     *   lines: [{input_id, output_id, is_code}]
     */
    public function saveNodes(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'flow_id' => 'required|integer',
            'nodes' => 'required|array',
            'lines' => 'required|array',
            'nodes.*.node_no' => 'required|string',
            'nodes.*.app_alias' => 'required|string|max:50',
            'nodes.*.app_id' => 'nullable|integer',
            'nodes.*.form_data' => 'nullable|array',
            'nodes.*.position_x' => 'nullable|integer',
            'nodes.*.position_y' => 'nullable|integer',
            'nodes.*.is_code' => 'nullable|integer|in:0,1',
            'lines.*.input_id' => 'required|string',
            'lines.*.output_id' => 'required|string',
            'lines.*.is_code' => 'nullable|integer|in:0,1',
            'lines.*.form_data' => 'nullable|array',
        ]);

        $flowId = (int) $data['flow_id'];
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        DB::transaction(function () use ($flowId, $data) {
            // 收集保留的节点编号与连线标识，用于清理孤儿代码
            $keepNodeNos = collect($data['nodes'])->pluck('node_no')->map(fn($v) => (string) $v)->toArray();
            $keepLineKeys = [];
            foreach ($data['lines'] as $line) {
                $keepLineKeys[] = $line['input_id'] . '|' . $line['output_id'];
            }

            // 快照已有 form_data：全量保存（如画布自动保存）传入的 form_data 可能为空，
            // 此时应保留数据库中已保存的节点/连线表单，避免结构同步误清空表单数据
            $existingNodes = FlowNode::where('flow_id', $flowId)->get();
            $nodeFormSnapshot = [];   // node_no => form_data
            $lineFormSnapshot = [];   // input_id|output_id => form_data
            foreach ($existingNodes as $exist) {
                if ((string) $exist->node_no === (string) FlowNode::LINE_NODE_NO) {
                    $lineFormSnapshot[$exist->input_id . '|' . $exist->output_id] = $exist->form_data;
                } else {
                    $nodeFormSnapshot[(string) $exist->node_no] = $exist->form_data;
                }
            }

            // 全量覆盖节点与连线（代码由 saveCode 独立管理，不随节点保存删除）
            FlowNode::where('flow_id', $flowId)->delete();

            // 写入节点
            foreach ($data['nodes'] as $node) {
                $formData = $node['form_data'] ?? [];
                // 传入为空但历史有值时，保留历史表单数据
                if (empty($formData) && !empty($nodeFormSnapshot[(string) $node['node_no']] ?? null)) {
                    $formData = $nodeFormSnapshot[(string) $node['node_no']];
                }
                FlowNode::create([
                    'flow_id' => $flowId,
                    'node_no' => $node['node_no'],
                    'app_id' => $node['app_id'] ?? 0,
                    'app_alias' => $node['app_alias'],
                    'form_data' => $formData,
                    'position_x' => $node['position_x'] ?? 0,
                    'position_y' => $node['position_y'] ?? 0,
                    'is_code' => $node['is_code'] ?? 0,
                    'input_id' => '',
                    'output_id' => '',
                ]);
            }

            // 写入连线（node_no='0' 标识）
            foreach ($data['lines'] as $line) {
                $lineForm = $line['form_data'] ?? [];
                $lineKey = $line['input_id'] . '|' . $line['output_id'];
                if (empty($lineForm) && !empty($lineFormSnapshot[$lineKey] ?? null)) {
                    $lineForm = $lineFormSnapshot[$lineKey];
                }
                FlowNode::create([
                    'flow_id' => $flowId,
                    'node_no' => FlowNode::LINE_NODE_NO,
                    'app_id' => 0,
                    'app_alias' => 'flow_line',
                    'form_data' => $lineForm,
                    'position_x' => 0,
                    'position_y' => 0,
                    'is_code' => $line['is_code'] ?? 0,
                    'input_id' => $line['input_id'],
                    'output_id' => $line['output_id'],
                ]);
            }

            // 清理孤儿代码：节点或连线已被删除时，对应的代码记录一并删除
            $allCodes = FlowCode::where('flow_id', $flowId)->get();
            foreach ($allCodes as $code) {
                if ($code->type === 'node') {
                    // node 类型：node_id 存的是 Drawflow 节点 ID（即 node_no）
                    if (!in_array((string) $code->node_id, $keepNodeNos, true)) {
                        $code->delete();
                    }
                } else {
                    // line 类型：用 input_id|output_id 标识连线
                    $lineKey = $code->input_id . '|' . $code->output_id;
                    if (!in_array($lineKey, $keepLineKeys, true)) {
                        $code->delete();
                    }
                }
            }
        });

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
        ]);
    }

    /**
     * 保存单个节点的表单数据
     *
     * 仅更新指定节点的 form_data（及 is_code），不影响其它节点与连线。
     * 供属性配置面板「保存」按钮使用。
     *
     * 请求体：
     *   flow_id, node_no, form_data, is_code(可选)
     */
    public function saveNode(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'flow_id' => 'required|integer',
            'node_no' => 'required|string',
            'form_data' => 'nullable|string',
            'is_code' => 'nullable|integer|in:0,1',
        ]);

        $flowId = (int) $data['flow_id'];
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $node = FlowNode::where('flow_id', $flowId)
            ->where('node_no', $data['node_no'])
            ->where('node_no', '!=', FlowNode::LINE_NODE_NO)
            ->first();

        if (!$node) {
            return response()->json([
                'code' => 1,
                'message' => '节点不存在',
            ]);
        }

        // form_data 以 JSON 字符串传入，解析为数组存储
        $formData = [];
        if (!empty($data['form_data'])) {
            $decoded = json_decode($data['form_data'], true);
            if (is_array($decoded)) {
                $formData = $decoded;
            }
        }

        $node->form_data = $formData;
        if (array_key_exists('is_code', $data)) {
            $node->is_code = $data['is_code'];
        }
        $node->save();

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
        ]);
    }

    /**
     * 保存节点/连线代码
     *
     * 请求体：
     *   flow_id, node_id(节点主键ID 或 节点编号), type(node|line),
     *   input_id(连线源节点编号), output_id(连线目标节点编号), content
     */
    public function saveCode(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'flow_id' => 'required|integer',
            'node_id' => 'required|integer',
            'type' => 'required|string|in:node,line',
            'input_id' => 'nullable|string',
            'output_id' => 'nullable|string',
            'content' => 'nullable|string',
        ]);

        $flowId = (int) $data['flow_id'];
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $query = FlowCode::where('flow_id', $flowId)
            ->where('node_id', $data['node_id'])
            ->where('type', $data['type']);

        if ($data['type'] === 'line') {
            $query->where('input_id', $data['input_id'] ?? '')
                ->where('output_id', $data['output_id'] ?? '');
        }

        $content = $data['content'] ?? '';
        // 代码内容为空视为清除代码：删除代码记录并将 is_code 置 0，避免画布仍标记含代码
        $isEmpty = trim($content) === '';

        $code = $query->first();

        if ($isEmpty) {
            if ($code) {
                $code->delete();
                $code = null;
            }
        } else {
            if ($code) {
                $code->update(['content' => $content]);
            } else {
                $code = FlowCode::create([
                    'flow_id' => $flowId,
                    'node_id' => $data['node_id'],
                    'type' => $data['type'],
                    'input_id' => $data['input_id'] ?? '',
                    'output_id' => $data['output_id'] ?? '',
                    'content' => $content,
                ]);
            }
        }

        // 标记节点/连线是否含代码（清空则取消标记）
        $isCode = $isEmpty ? 0 : 1;
        if ($data['type'] === 'node') {
            // node_id 是 Drawflow 节点 ID（即 node_no），用 flow_id + node_no 定位
            FlowNode::where('flow_id', $flowId)
                ->where('node_no', $data['node_id'])
                ->update(['is_code' => $isCode]);
        } else {
            FlowNode::where('flow_id', $flowId)
                ->where('node_no', FlowNode::LINE_NODE_NO)
                ->where('input_id', $data['input_id'] ?? '')
                ->where('output_id', $data['output_id'] ?? '')
                ->update(['is_code' => $isCode]);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $code,
        ]);
    }

    /**
     * 获取节点/连线代码
     */
    public function getCode(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'flow_id' => 'required|integer',
            'node_id' => 'required|integer',
            'type' => 'required|string|in:node,line',
            'input_id' => 'nullable|string',
            'output_id' => 'nullable|string',
        ]);

        $flowId = (int) $data['flow_id'];
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $query = FlowCode::where('flow_id', $flowId)
            ->where('node_id', $data['node_id'])
            ->where('type', $data['type']);

        if ($data['type'] === 'line') {
            $query->where('input_id', $data['input_id'] ?? '')
                ->where('output_id', $data['output_id'] ?? '');
        }

        $code = $query->first();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $code ? [
                'id' => $code->id,
                'content' => $code->content,
            ] : null,
        ]);
    }

    /**
     * 运行日志 · 左栏日期列表
     *
     * 按运行日期（start_at 的年月日）分组统计，返回日期与当日运行次数。
     */
    public function runLogDates(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $dates = FlowLog::where('flow_id', $flowId)
            ->selectRaw('DATE(start_at) as run_date, COUNT(*) as total')
            ->groupBy('run_date')
            ->orderByDesc('run_date')
            ->get()
            ->map(function ($row) {
                return [
                    'date' => (string) $row->run_date,
                    'total' => (int) $row->total,
                ];
            })
            ->filter(fn($item) => $item['date'] !== '')
            ->values();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $dates,
        ]);
    }

    /**
     * 运行日志 · 指定日期的日志列表
     *
     * 未传 date 时返回最新一批（不限日期，取最近 50 条），用于实时动态展示。
     */
    public function runLogs(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $date = $request->query('date');

        $query = FlowLog::where('flow_id', $flowId)->orderByDesc('id');
        if (!empty($date)) {
            $query->whereRaw('DATE(start_at) = ?', [$date]);
        } else {
            $query->limit(50);
        }

        $statusMap = FlowLog::statusMap();
        $runModeMap = FlowLog::runModeMap();

        $logs = $query->get()->map(function ($log) use ($statusMap, $runModeMap) {
            return [
                'id' => $log->id,
                'status' => $log->status,
                'status_name' => $statusMap[$log->status] ?? '未知',
                'run_mode' => $log->run_mode,
                'run_mode_name' => $runModeMap[$log->run_mode] ?? '未知',
                'output' => $log->output,
                'error' => $log->error,
                'duration' => $log->duration,
                'start_at' => $log->start_at ? $log->start_at->format('Y-m-d H:i:s') : '',
                'end_at' => $log->end_at ? $log->end_at->format('Y-m-d H:i:s') : '',
            ];
        });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $logs,
        ]);
    }

    /**
     * 运行调试 · 实例列表
     *
     * 每次运行即一个实例，取有轨迹记录的运行日志。
     */
    public function debugInstances(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        // 有轨迹的 log_id 集合
        $logIds = FlowTraceStep::where('flow_id', $flowId)
            ->distinct()
            ->pluck('log_id')
            ->all();

        if (empty($logIds)) {
            return response()->json(['code' => 0, 'message' => 'success', 'data' => []]);
        }

        $statusMap = FlowLog::statusMap();

        $instances = FlowLog::where('flow_id', $flowId)
            ->whereIn('id', $logIds)
            ->orderByDesc('id')
            ->get()
            ->map(function ($log) use ($statusMap) {
                return [
                    'log_id' => $log->id,
                    'status' => $log->status,
                    'status_name' => $statusMap[$log->status] ?? '未知',
                    'duration' => $log->duration,
                    'start_at' => $log->start_at ? $log->start_at->format('Y-m-d H:i:s') : '',
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $instances,
        ]);
    }

    /**
     * 运行调试 · 单实例轨迹详情
     *
     * 返回该实例走过的节点与连线序列，供画布绿色高亮回放。
     */
    public function traceDetail(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $logId = (int) $request->query('log_id');
        if ($logId <= 0) {
            return response()->json(['code' => 1, 'message' => '缺少 log_id']);
        }

        $steps = FlowTraceStep::where('flow_id', $flowId)
            ->where('log_id', $logId)
            ->orderBy('step_no')
            ->get()
            ->map(function ($step) {
                return [
                    'step_no' => $step->step_no,
                    'kind' => $step->kind,
                    'node_no' => $step->node_no,
                    'app_alias' => $step->app_alias,
                    'from_node_no' => $step->from_node_no,
                    'to_node_no' => $step->to_node_no,
                    'status' => $step->status,
                    'message' => $step->message,
                    'result_data' => $step->result_data,
                    'duration' => $step->duration,
                    'create_time' => $step->create_time ? $step->create_time->format('Y-m-d H:i:s') : '',
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $steps,
        ]);
    }
}
