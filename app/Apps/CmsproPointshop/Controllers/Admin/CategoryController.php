<?php

namespace App\Apps\CmsproPointshop\Controllers\Admin;

use App\Apps\CmsproPointshop\Services\CategoryService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CategoryController extends Controller
{
    protected $service;

    public function __construct(CategoryService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json($this->service->getList($request->all()));
    }

    public function all()
    {
        return response()->json($this->service->getAll());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'icon' => 'nullable|string|max:255',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);
        return response()->json($this->service->store($data));
    }

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|string|max:50',
            'icon' => 'nullable|string|max:255',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);
        return response()->json($this->service->update($id, $data));
    }

    public function destroy(int $id)
    {
        return response()->json($this->service->destroy($id));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|integer|in:0,1']);
        return response()->json($this->service->updateStatus($id, $data['status']));
    }

    public function batchDelete(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array']);
        return response()->json($this->service->batchDelete($data['ids']));
    }
}
