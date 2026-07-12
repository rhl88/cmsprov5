<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\Tag;
use App\Apps\CmsproForum\Models\TopicTag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    /**
     * 返回标签列表页面
     */
    public function index()
    {
        $tags = Tag::orderBy('create_time', 'desc')->paginate(20);

        return view('cmspro.forum::Admin.tags.index', compact('tags'));
    }

    /**
     * 返回创建标签表单页面
     */
    public function create()
    {
        return view('cmspro.forum::Admin.tags.form');
    }

    /**
     * 创建标签
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:30|unique:app_cmspro_forum_tags,name',
            'slug' => 'required|string|max:30|unique:app_cmspro_forum_tags,slug',
        ], [
            'name.required' => '标签名称不能为空',
            'name.unique' => '标签名称已存在',
            'slug.required' => 'URL标识不能为空',
            'slug.unique' => 'URL标识已存在',
        ]);

        $tag = Tag::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
        ]);

        return response()->json(['code' => 0, 'msg' => '标签创建成功', 'data' => $tag]);
    }

    /**
     * 返回编辑标签表单页面
     */
    public function edit($id)
    {
        $tag = Tag::findOrFail($id);

        return view('cmspro.forum::Admin.tags.form', compact('tag'));
    }

    /**
     * 获取单个标签详情
     */
    public function show($id)
    {
        $tag = Tag::findOrFail($id);
        return response()->json(['code' => 0, 'msg' => '', 'data' => $tag]);
    }

    /**
     * 更新标签
     */
    public function update(Request $request, $id)
    {
        $tag = Tag::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:30|unique:app_cmspro_forum_tags,name,' . $id,
            'slug' => 'required|string|max:30|unique:app_cmspro_forum_tags,slug,' . $id,
        ], [
            'name.required' => '标签名称不能为空',
            'name.unique' => '标签名称已存在',
            'slug.required' => 'URL标识不能为空',
            'slug.unique' => 'URL标识已存在',
        ]);

        $tag->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
        ]);

        return response()->json(['code' => 0, 'msg' => '标签更新成功', 'data' => $tag]);
    }

    /**
     * 删除标签
     */
    public function destroy($id)
    {
        $tag = Tag::findOrFail($id);

        // 删除帖子与标签的关联
        TopicTag::where('tag_id', $tag->id)->delete();

        $tag->delete();

        return response()->json(['code' => 0, 'msg' => '标签删除成功', 'data' => null]);
    }

    /**
     * 标签列表API（返回JSON，供Layui table使用）
     */
    public function list(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $query = Tag::query();

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('name', 'like', "%{$keyword}%");
        }

        $tags = $query->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $tags->total(),
            'data' => $tags->items(),
        ]);
    }

    /**
     * 批量删除标签
     */
    public function batchDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['code' => 1, 'msg' => '请选择要删除的标签', 'data' => null]);
        }

        // 删除关联
        \App\Apps\CmsproForum\Models\TopicTag::whereIn('tag_id', $ids)->delete();
        Tag::whereIn('id', $ids)->delete();

        return response()->json(['code' => 0, 'msg' => '批量删除成功', 'data' => null]);
    }
}
