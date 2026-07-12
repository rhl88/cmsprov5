<?php

namespace App\Apps\CmsproBangfan\Controllers\AdminApi;

use App\Apps\CmsproBangfan\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectApiController extends Controller
{
    /**
     * 获取项目列表
     */
    public function index(Request $request): JsonResponse
    {
        $query = Project::orderBy('sort', 'asc')->orderBy('create_time', 'asc');

        // 搜索过滤
        if ($keyword = $request->input('keyword')) {
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('domain', 'like', "%{$keyword}%")
                  ->orWhere('tagline', 'like', "%{$keyword}%")
                  ->orWhere('pinyin', 'like', "%{$keyword}%");
            });
        }

        // 状态过滤
        if ($request->has('status') && $request->input('status') !== '') {
            $query->where('status', (int) $request->input('status'));
        }

        $projects = $query->get()->map(function ($project) {
            return [
                'id' => $project->id,
                'name' => $project->name,
                'pinyin' => $project->pinyin,
                'domain' => $project->domain,
                'tagline' => $project->tagline,
                'description' => $project->description,
                'href' => $project->href,
                'icon' => $project->icon,
                'platforms' => $project->platforms,
                'status' => $project->status,
                'featured' => $project->featured,
                'sort' => $project->sort,
                'create_time' => $project->create_time?->format('Y-m-d H:i:s'),
                'update_time' => $project->update_time?->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $projects,
            'timestamp' => time(),
        ]);
    }

    /**
     * 创建项目
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'pinyin' => 'nullable|string|max:255',
            'domain' => 'required|string|max:255',
            'tagline' => 'required|string|max:255',
            'description' => 'required|string',
            'href' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:50',
            'platforms' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
            'featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer',
        ]);

        // 如果未提供href，使用域名生成
        if (empty($validated['href'])) {
            $validated['href'] = 'https://' . $validated['domain'];
        }

        // 如果未提供sort，自动递增
        if (!isset($validated['sort'])) {
            $validated['sort'] = (Project::max('sort') ?? -1) + 1;
        }

        $project = Project::create($validated);

        return response()->json([
            'code' => 0,
            'message' => '创建成功',
            'data' => $project,
            'timestamp' => time(),
        ]);
    }

    /**
     * 获取单个项目详情
     */
    public function show($id): JsonResponse
    {
        $project = Project::findOrFail($id);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $project,
            'timestamp' => time(),
        ]);
    }

    /**
     * 更新项目
     */
    public function update(Request $request, $id): JsonResponse
    {
        $project = Project::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'pinyin' => 'nullable|string|max:255',
            'domain' => 'sometimes|string|max:255',
            'tagline' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'href' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:50',
            'platforms' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
            'featured' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer',
        ]);

        $project->update($validated);

        return response()->json([
            'code' => 0,
            'message' => '更新成功',
            'data' => $project->fresh(),
            'timestamp' => time(),
        ]);
    }

    /**
     * 删除项目
     */
    public function destroy($id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $project->delete();

        return response()->json([
            'code' => 0,
            'message' => '删除成功',
            'data' => null,
            'timestamp' => time(),
        ]);
    }

    /**
     * 切换精选状态
     */
    public function toggleFeatured($id): JsonResponse
    {
        $project = Project::findOrFail($id);
        $project->featured = $project->featured ? 0 : 1;
        $project->save();

        return response()->json([
            'code' => 0,
            'message' => $project->featured ? '已设为精选' : '已取消精选',
            'data' => $project,
            'timestamp' => time(),
        ]);
    }

    /**
     * 批量更新排序
     */
    public function updateSort(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|integer|exists:app_cmspro_bangfan_projects,id',
            'items.*.sort' => 'required|integer',
        ]);

        foreach ($validated['items'] as $item) {
            Project::where('id', $item['id'])->update(['sort' => $item['sort']]);
        }

        return response()->json([
            'code' => 0,
            'message' => '排序更新成功',
            'data' => null,
            'timestamp' => time(),
        ]);
    }
}
