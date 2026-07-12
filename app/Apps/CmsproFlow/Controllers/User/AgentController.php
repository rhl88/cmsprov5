<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\FlowTemplate;
use App\Apps\CmsproFlow\Services\TextToFlowService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端：AI 创建工作流
 *
 * 用户输入一句话 → TextToFlowService → 自动生成 Flow
 */
class AgentController extends Controller
{
    protected TextToFlowService $textToFlow;

    public function __construct(TextToFlowService $textToFlow)
    {
        $this->textToFlow = $textToFlow;
    }

    /**
     * AI 创建对话框视图（嵌入到用户端流程列表的弹窗）
     */
    public function createView()
    {
        return view('cmspro.flow::user.agent.create');
    }

    /**
     * AI 创建工作流
     *
     * POST /user/api/cmspro/flow/agent/create
     * Body: { "prompt": "每天凌晨3点抓取论坛热帖生成摘要发布" }
     */
    public function create(Request $request)
    {
        $data = $request->validate([
            'prompt' => 'required|string|max:2000',
            'use_template' => 'nullable|boolean',
            'model_id' => 'nullable|integer',
            'run_mode' => 'nullable|integer|in:1,2,3',
            'parent_id' => 'nullable|integer|min:0',
        ]);

        $userId = $request->user()->id;
        $useTemplate = $data['use_template'] ?? false;
        $runMode = isset($data['run_mode']) ? (int) $data['run_mode'] : null;
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : 0;

        // 解析当前用户可用的 AI 模型凭证（所选模型 → 用户默认 → 系统默认）
        if (!$this->textToFlow->useUserModel($userId, $data['model_id'] ?? null)) {
            return response()->json([
                'code' => 1,
                'message' => '尚未配置可用的 AI 模型，请先在「AI 模型」中添加并启用一个模型',
                'data' => new \stdClass(),
            ]);
        }

        $result = $this->textToFlow->createFlowFromPrompt(
            $data['prompt'],
            $userId,
            $useTemplate,
            $runMode,
            $parentId
        );

        if ($result['success']) {
            return response()->json([
                'code' => 0,
                'message' => $result['message'],
                'data' => [
                    'flow_id' => $result['flow_id'],
                    'agent_id' => $result['agent_id'],
                ],
            ]);
        }

        return response()->json([
            'code' => 1,
            'message' => $result['message'],
            'data' => [
                'agent_id' => $result['agent_id'],
            ],
        ]);
    }

    /**
     * AI 优化提示词
     *
     * POST /user/api/cmspro/flow/agent/optimize
     * Body: { "text": "抓论坛帖子发首页", "model_id": 1 }
     */
    public function optimize(Request $request)
    {
        $data = $request->validate([
            'text' => 'required|string|max:2000',
            'model_id' => 'nullable|integer',
        ]);

        $userId = $request->user()->id;

        // 解析当前用户可用的 AI 模型凭证（所选模型 → 用户默认 → 系统默认）
        if (!$this->textToFlow->useUserModel($userId, $data['model_id'] ?? null)) {
            return response()->json([
                'code' => 1,
                'message' => '尚未配置可用的 AI 模型，请先在「AI 模型」中添加并启用一个模型',
                'data' => new \stdClass(),
            ]);
        }

        $result = $this->textToFlow->optimizePrompt($data['text']);

        if ($result['success']) {
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => ['optimized' => $result['optimized']],
            ]);
        }

        return response()->json([
            'code' => 1,
            'message' => $result['error'] ?? '优化失败',
            'data' => new \stdClass(),
        ]);
    }

    /**
     * 获取 AI 创建记录详情
     *
     * GET /user/api/cmspro/flow/agent/detail?agent_id=1
     */
    public function detail(Request $request)
    {
        $data = $request->validate([
            'agent_id' => 'required|integer',
        ]);

        $agent = \App\Apps\CmsproFlow\Models\FlowAgent::where('id', $data['agent_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$agent) {
            return response()->json(['code' => 1, 'message' => '记录不存在']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'agent' => $agent,
                'llm_response' => $agent->getLlmResponse(),
                'parsed_definition' => $agent->getParsedDefinition(),
            ],
        ]);
    }

    /**
     * 获取可用的模板列表
     *
     * GET /user/api/cmspro/flow/agent/templates
     */
    public function templates(Request $request)
    {
        $templates = FlowTemplate::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get([
                'id', 'name', 'alias', 'category', 'description', 'icon',
                'trigger_type', 'prompt_hint', 'params_schema',
            ]);

        $grouped = [];
        foreach ($templates as $template) {
            $cat = $template->category ?? 'common';
            if (!isset($grouped[$cat])) {
                $grouped[$cat] = [
                    'category' => $cat,
                    'label' => FlowTemplate::categoryMap()[$cat] ?? $cat,
                    'templates' => [],
                ];
            }
            $grouped[$cat]['templates'][] = $template;
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => array_values($grouped),
        ]);
    }

    /**
     * AI 补充节点：在设计器中选中一个节点，让 AI 建议其下游节点
     *
     * POST /user/api/cmspro/flow/agent/suggest
     * Body: {
     *   flow_id: 1,
     *   from_node_no: "ai_1",
     *   hint: "补充说明（可选）",
     *   context: { nodes: [...], lines: [...] }  // 前端设计器当前画布数据
     * }
     */
    public function suggest(Request $request)
    {
        $data = $request->validate([
            'flow_id' => 'required|integer',
            'from_node_no' => 'required|string|max:50',
            'hint' => 'nullable|string|max:500',
            'model_id' => 'nullable|integer',
            'context' => 'required|array',
            'context.nodes' => 'required|array',
            'context.lines' => 'nullable|array',
        ]);

        $flow = \App\Apps\CmsproFlow\Models\Flow::where('id', $data['flow_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在']);
        }

        // 解析当前用户可用的 AI 模型凭证
        if (!$this->textToFlow->useUserModel($request->user()->id, $data['model_id'] ?? null)) {
            return response()->json([
                'code' => 1,
                'message' => '尚未配置可用的 AI 模型，请先在「AI 模型」中添加并启用一个模型',
                'data' => ['nodes' => [], 'edges' => []],
            ]);
        }

        $context = [
            'nodes' => $data['context']['nodes'] ?? [],
            'lines' => $data['context']['lines'] ?? [],
        ];

        $result = $this->textToFlow->suggestNextNodes(
            $context,
            $data['from_node_no'],
            $data['hint'] ?? '',
            (int) ($flow->run_mode ?? \App\Apps\CmsproFlow\Models\Flow::RUN_MODE_ONLINE)
        );

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'],
            'data' => [
                'nodes' => $result['nodes'],
                'edges' => $result['edges'],
            ],
        ]);
    }

    /**
     * AI 对话完善整个工作流：基于当前拓扑 + 用户指令，重建整个流程
     *
     * POST /user/api/cmspro/flow/agent/refine
     * Body: {
     *   flow_id: 1,
     *   instruction: "增加一个邮件通知节点并优化流程顺序",
     *   context: { nodes: [...], lines: [...] }  // 前端设计器当前画布数据
     * }
     */
    public function refine(Request $request)
    {
        $data = $request->validate([
            'flow_id' => 'required|integer',
            'instruction' => 'required|string|max:2000',
            'model_id' => 'nullable|integer',
            // context 可选：设计器会带上当前画布拓扑；空画布 / 直接调用时允许缺省，
            // 下方取值处已用 ?? [] 兜底，AI 将基于空拓扑从零完善。
            'context' => 'nullable|array',
            'context.nodes' => 'nullable|array',
            'context.lines' => 'nullable|array',
        ]);

        $flow = \App\Apps\CmsproFlow\Models\Flow::where('id', $data['flow_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在']);
        }

        // 解析当前用户可用的 AI 模型凭证
        if (!$this->textToFlow->useUserModel($request->user()->id, $data['model_id'] ?? null)) {
            return response()->json([
                'code' => 1,
                'message' => '尚未配置可用的 AI 模型，请先在「AI 模型」中添加并启用一个模型',
                'data' => ['flow_id' => $flow->id, 'node_count' => 0],
            ]);
        }

        $context = [
            'nodes' => $data['context']['nodes'] ?? [],
            'lines' => $data['context']['lines'] ?? [],
        ];

        $result = $this->textToFlow->refineFlow(
            $flow->id,
            $request->user()->id,
            $data['instruction'],
            $context
        );

        return response()->json([
            'code' => $result['success'] ? 0 : 1,
            'message' => $result['message'],
            'data' => [
                'flow_id' => $result['flow_id'],
                'node_count' => $result['node_count'],
            ],
        ]);
    }

    /**
     * 校验 AI 创建的流程
     *
     * GET /user/api/cmspro/flow/agent/validate?flow_id=1
     */
    public function validateFlow(Request $request)
    {
        $data = $request->validate([
            'flow_id' => 'required|integer',
        ]);

        $flow = \App\Apps\CmsproFlow\Models\Flow::where('id', $data['flow_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在']);
        }

        $result = $this->textToFlow->validateFlow($flow->id);

        return response()->json([
            'code' => $result['valid'] ? 0 : 1,
            'message' => $result['valid'] ? '校验通过' : '校验发现问题',
            'data' => $result,
        ]);
    }
}
