<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\TagService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TagController extends Controller
{
    protected $tagService;

    public function __construct(TagService $tagService)
    {
        $this->tagService = $tagService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['status']);
        return response()->json($this->tagService->getList($params));
    }

    public function store(Request $request)
    {
        $data = $request->only(['name', 'slug', 'status']);
        return response()->json($this->tagService->create($data));
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['name', 'slug', 'status']);
        return response()->json($this->tagService->update($id, $data));
    }

    public function destroy($id)
    {
        return response()->json($this->tagService->destroy($id));
    }
}
