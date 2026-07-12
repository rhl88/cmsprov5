<?php

namespace App\Apps\CmsproSignin\Controllers\Admin;

use App\Apps\CmsproSignin\Services\TreasureService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TreasureController extends Controller
{
    protected $service;

    public function __construct(TreasureService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function all()
    {
        return response()->json(
            ApiResponse::success($this->service->getAll())
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'min_points' => 'required|integer|min:0',
            'max_points' => 'required|integer|min:0|gte:min_points',
            'probability' => 'required|numeric|min:0|max:100',
            'points_type_id' => 'nullable|integer',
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
            'name' => 'required|string|max:100',
            'min_points' => 'required|integer|min:0',
            'max_points' => 'required|integer|min:0|gte:min_points',
            'probability' => 'required|numeric|min:0|max:100',
            'points_type_id' => 'nullable|integer',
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
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }
}
