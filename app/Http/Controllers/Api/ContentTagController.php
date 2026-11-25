<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Content\StoreContentTagRequest;
use App\Http\Requests\Content\UpdateContentTagRequest;
use App\Services\ContentTagService;
use Illuminate\Http\Request;

class ContentTagController extends Controller
{
    protected $tagService;

    public function __construct(ContentTagService $tagService)
    {
        $this->tagService = $tagService;
    }

    public function index(Request $request)
    {
        $result = $this->tagService->index($request->all());

        return response()->json($result);
    }

    /**
     * 各类型启用标签的名称列表，供内容表单/设计器渲染多选组
     */
    public function options()
    {
        $result = $this->tagService->options();

        return response()->json($result);
    }

    public function store(StoreContentTagRequest $request)
    {
        $result = $this->tagService->store($request->validated());

        return response()->json($result);
    }

    public function show($id)
    {
        $result = $this->tagService->show((int) $id);

        return response()->json($result);
    }

    public function update(UpdateContentTagRequest $request, $id)
    {
        $result = $this->tagService->update((int) $id, $request->validated());

        return response()->json($result);
    }

    public function destroy($id)
    {
        $result = $this->tagService->destroy((int) $id);

        return response()->json($result);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:0,1',
        ]);

        $result = $this->tagService->updateStatus((int) $id, (int) $request->status);

        return response()->json($result);
    }

    public function saveSort(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
            'sorts' => 'required|array',
            'sorts.*' => 'integer',
        ]);

        $result = $this->tagService->saveSort($request->ids, $request->sorts);

        return response()->json($result);
    }
}
