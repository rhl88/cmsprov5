<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\FilterOptionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FilterOptionController extends Controller
{
    protected $filterOptionService;

    public function __construct(FilterOptionService $filterOptionService)
    {
        $this->filterOptionService = $filterOptionService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['group', 'platform', 'status']);
        return response()->json($this->filterOptionService->getList($params));
    }

    public function store(Request $request)
    {
        $data = $request->only(['name', 'slug', 'group', 'parent', 'platform', 'icon', 'sort_order', 'status']);
        return response()->json($this->filterOptionService->create($data));
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['name', 'slug', 'group', 'parent', 'platform', 'icon', 'sort_order', 'status']);
        return response()->json($this->filterOptionService->update($id, $data));
    }

    public function destroy($id)
    {
        return response()->json($this->filterOptionService->destroy($id));
    }
}
