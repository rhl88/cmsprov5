<?php

namespace App\Apps\Boxcode\Controllers\Front;

use App\Apps\Boxcode\Models\Category;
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

    public function show($slug)
    {
        $category = Category::where('slug', $slug)->first();
        if (!$category) {
            abort(404);
        }
        return view('boxcode::front.category.list', ['category' => $category]);
    }

    public function list(Request $request)
    {
        $params = $request->only(['platform', 'status']);
        $params['status'] = 1;
        return response()->json($this->categoryService->getTree($params));
    }
}
