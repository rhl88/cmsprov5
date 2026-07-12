<?php

namespace App\Apps\CmsproAistock\Controllers\Admin;

use App\Apps\CmsproAistock\Models\Keyword;
use App\Apps\CmsproAistock\Models\Platform;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 关键词管理控制器
 */
class KeywordController extends Controller
{
    public function index()
    {
        return view('aistock::Admin.keywords.index');
    }

    public function list(Request $request)
    {
        $query = Keyword::query();

        if ($keyword = $request->input('keyword')) {
            $query->where('keyword', 'like', "%{$keyword}%");
        }
        if ($category = $request->input('category')) {
            $query->where('category', $category);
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

        // 补充平台名称
        $platformCache = Platform::pluck('name', 'id');
        $list->each(function ($item) use ($platformCache) {
            if (empty($item->platform_ids)) {
                $item->platform_names = '所有平台';
            } else {
                $ids = array_filter(array_map('intval', explode(',', $item->platform_ids)));
                $names = [];
                foreach ($ids as $pid) {
                    if (isset($platformCache[$pid])) {
                        $names[] = $platformCache[$pid];
                    }
                }
                $item->platform_names = $names ? implode('、', $names) : '所有平台';
            }
        });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'count' => $total,
            'data' => $list,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'keyword' => 'required|string|max:100',
            'category' => 'nullable|string|max:50',
            'platform_ids' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $keyword = Keyword::create([
                'keyword' => $request->input('keyword'),
                'category' => $request->input('category', ''),
                'platform_ids' => $request->input('platform_ids', ''),
                'status' => (int) $request->input('status', 1),
            ]);

            return response()->json(['code' => 0, 'message' => '创建成功', 'data' => $keyword]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function update(Request $request, $id)
    {
        $keyword = Keyword::find($id);
        if (!$keyword) {
            return response()->json(['code' => 404, 'message' => '关键词不存在'], 404);
        }

        $request->validate([
            'keyword' => 'required|string|max:100',
            'category' => 'nullable|string|max:50',
            'platform_ids' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $keyword->update([
            'keyword' => $request->input('keyword'),
            'category' => $request->input('category', ''),
            'platform_ids' => $request->input('platform_ids', ''),
            'status' => (int) $request->input('status', 1),
        ]);

        return response()->json(['code' => 0, 'message' => '更新成功', 'data' => $keyword]);
    }

    public function destroy($id)
    {
        $keyword = Keyword::find($id);
        if (!$keyword) {
            return response()->json(['code' => 404, 'message' => '关键词不存在'], 404);
        }

        $keyword->delete();
        return response()->json(['code' => 0, 'message' => '删除成功']);
    }
}
