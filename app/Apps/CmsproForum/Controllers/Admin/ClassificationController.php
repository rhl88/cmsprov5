<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Apps\CmsproForum\Models\Classification;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ClassificationController extends Controller
{
    /**
     * 分类管理页面（弹窗层）
     */
    public function index(Request $request)
    {
        $categoryId = $request->input('category_id', 0);
        return view('cmspro.forum::Admin.classifications.index', [
            'category_id' => $categoryId,
        ]);
    }

    /**
     * 分类列表API（按版块ID过滤）
     */
    public function list(Request $request)
    {
        $categoryId = $request->input('category_id');

        if (empty($categoryId)) {
            return response()->json(['code' => 1, 'msg' => '缺少版块参数', 'data' => null]);
        }

        $query = Classification::where('category_id', $categoryId);

        $classifications = $query->orderBy('sort', 'asc')->get();

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $classifications,
        ]);
    }

    /**
     * 新增分类
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|integer|exists:app_cmspro_forum_categories,id',
            'name' => 'required|string|max:50',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $classification = Classification::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'sort' => $validated['sort'] ?? 0,
            'status' => $validated['status'] ?? 1,
        ]);

        return response()->json(['code' => 0, 'msg' => '分类创建成功', 'data' => $classification]);
    }

    /**
     * 分类详情
     */
    public function show($id)
    {
        $classification = Classification::find($id);

        if (!$classification) {
            return response()->json(['code' => 1, 'msg' => '分类不存在', 'data' => null]);
        }

        return response()->json(['code' => 0, 'msg' => '', 'data' => $classification]);
    }

    /**
     * 更新分类
     */
    public function update(Request $request, $id)
    {
        $classification = Classification::find($id);

        if (!$classification) {
            return response()->json(['code' => 1, 'msg' => '分类不存在', 'data' => null]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $classification->update([
            'name' => $validated['name'],
            'sort' => $validated['sort'] ?? $classification->sort,
            'status' => $validated['status'] ?? $classification->status,
        ]);

        return response()->json(['code' => 0, 'msg' => '更新成功', 'data' => null]);
    }

    /**
     * 删除分类
     */
    public function destroy($id)
    {
        $classification = Classification::find($id);

        if (!$classification) {
            return response()->json(['code' => 1, 'msg' => '分类不存在', 'data' => null]);
        }

        // 将该分类下的帖子 classification_id 置空
        \App\Apps\CmsproForum\Models\Topic::where('classification_id', $id)->update(['classification_id' => null]);

        $classification->delete();

        return response()->json(['code' => 0, 'msg' => '删除成功', 'data' => null]);
    }

    /**
     * 切换状态
     */
    public function toggleStatus(Request $request, $id)
    {
        $classification = Classification::find($id);

        if (!$classification) {
            return response()->json(['code' => 1, 'msg' => '分类不存在', 'data' => null]);
        }

        $classification->update([
            'status' => $classification->status === 1 ? 0 : 1,
        ]);

        return response()->json(['code' => 0, 'msg' => '更新成功', 'data' => null]);
    }
}
