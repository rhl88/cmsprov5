<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\Platform;
use App\Apps\CmsproAistock\Services\AiService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 采集平台管理控制器
 */
class PlatformController extends Controller
{
    /**
     * 平台管理页面
     */
    public function index()
    {
        return view('aistock::Admin.platforms.index');
    }

    /**
     * 平台列表API
     */
    public function list(Request $request)
    {
        $query = Platform::query();

        // 关键词搜索
        if ($name = $request->input('name')) {
            $query->where('name', 'like', "%{$name}%");
        }
        if ($code = $request->input('code')) {
            $query->where('code', 'like', "%{$code}%");
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $page = (int) $request->input('page', 1);
        $limit = (int) $request->input('limit', 20);

        $total = $query->count();
        $list = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'count' => $total,
            'data' => $list,
        ]);
    }

    /**
     * 平台详情
     */
    public function show($id)
    {
        $platform = Platform::find($id);
        if (!$platform) {
            return response()->json(['code' => 404, 'message' => '平台不存在'], 404);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $platform]);
    }

    /**
     * 新增平台
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'code' => 'required|string|max:50|unique:app_cmspro_aistock_platforms,code',
            'type' => 'required|integer|in:1,2,3,4',
            'api_url' => 'nullable|string|max:500',
            'api_method' => 'nullable|string|in:GET,POST',
            'crawl_interval' => 'required|integer|min:1|max:1440',
        ]);

        try {
            $platform = Platform::create([
                'name' => $request->input('name'),
                'code' => $request->input('code'),
                'type' => (int) $request->input('type'),
                'api_url' => $request->input('api_url'),
                'api_method' => $request->input('api_method', 'GET'),
                'api_headers' => $request->input('api_headers'),
                'api_params' => $request->input('api_params'),
                'parse_rule' => $request->input('parse_rule'),
                'crawl_interval' => (int) $request->input('crawl_interval'),
                'status' => (int) $request->input('status', 1),
            ]);

            return response()->json(['code' => 0, 'message' => '创建成功', 'data' => $platform]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 编辑平台
     */
    public function update(Request $request, $id)
    {
        $platform = Platform::find($id);
        if (!$platform) {
            return response()->json(['code' => 404, 'message' => '平台不存在'], 404);
        }

        $request->validate([
            'name' => 'nullable|string|max:50',
            'type' => 'nullable|integer|in:1,2,3,4',
            'api_url' => 'nullable|string|max:500',
            'api_method' => 'nullable|string|in:GET,POST',
            'crawl_interval' => 'nullable|integer|min:1|max:1440',
            'status' => 'nullable|integer|in:0,1',
        ]);

        // 仅更新请求中传递的字段
        $fillableFields = ['name', 'type', 'api_url', 'api_method', 'api_headers', 'api_params', 'parse_rule', 'crawl_interval', 'status'];
        $updateData = [];
        foreach ($fillableFields as $field) {
            if ($request->has($field)) {
                $value = $request->input($field);
                // 整型字段转换
                if (in_array($field, ['type', 'crawl_interval', 'status'])) {
                    $value = (int) $value;
                }
                $updateData[$field] = $value;
            }
        }

        try {
            $platform->update($updateData);

            return response()->json(['code' => 0, 'message' => '更新成功', 'data' => $platform]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 删除平台
     */
    public function destroy($id)
    {
        $platform = Platform::find($id);
        if (!$platform) {
            return response()->json(['code' => 404, 'message' => '平台不存在'], 404);
        }

        $platform->delete();
        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 批量删除平台
     */
    public function batchDestroy(Request $request)
    {
        $ids = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ])['ids'];

        $count = Platform::destroy($ids);

        return response()->json(['code' => 0, 'message' => "成功删除 {$count} 个平台"]);
    }

    /**
     * AI生成解析规则
     */
    public function aiGenerateConfig(Request $request)
    {
        $request->validate([
            'sample_json' => 'required|string',
        ]);

        try {
            $aiService = app(AiService::class);
            $result = $aiService->generateParseRule($request->input('sample_json'));

            if (!$result) {
                return response()->json(['code' => 400, 'message' => 'AI解析失败，请检查JSON数据是否有效或AI配置是否正确']);
            }

            return response()->json(['code' => 0, 'message' => '解析成功', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => 'AI解析异常：' . $e->getMessage()], 400);
        }
    }

    /**
     * 测试平台连接
     */
    public function test($id)
    {
        $platform = Platform::find($id);
        if (!$platform) {
            return response()->json(['code' => 404, 'message' => '平台不存在'], 404);
        }

        try {
            $crawlService = app(\App\Apps\CmsproAistock\Services\CrawlService::class);
            $keyword = new \App\Apps\CmsproAistock\Models\Keyword(['keyword' => '测试']);
            $result = $crawlService->crawlPlatformKeyword($platform, $keyword);

            return response()->json([
                'code' => $result['success'] ? 0 : 400,
                'message' => $result['success'] ? '连接成功，采集到 ' . $result['data_count'] . ' 条数据' : '连接失败',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '测试失败：' . $e->getMessage()], 400);
        }
    }
}
