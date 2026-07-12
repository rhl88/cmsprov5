<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\CategoryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CategoryController extends Controller
{
    protected $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['platform', 'status']);
        return response()->json($this->categoryService->getTree($params));
    }

    public function store(Request $request)
    {
        $data = $request->only(['name', 'slug', 'description', 'icon', 'platform', 'parent_id', 'sort_order', 'status']);
        return response()->json($this->categoryService->create($data));
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['name', 'slug', 'description', 'icon', 'platform', 'parent_id', 'sort_order', 'status']);
        return response()->json($this->categoryService->update($id, $data));
    }

    public function destroy($id)
    {
        return response()->json($this->categoryService->destroy($id));
    }
}
