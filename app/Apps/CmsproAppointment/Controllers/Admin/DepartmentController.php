<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Services\DepartmentService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DepartmentController extends Controller
{
    protected $service;

    public function __construct(DepartmentService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getList($request->all())
        );
    }

    public function tree(Request $request)
    {
        return response()->json(
            ApiResponse::success($this->service->getTree($request->all()))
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
            'institution_id' => 'required|integer',
            'name' => 'required|string|max:50',
            'parent_id' => 'nullable|integer',
            'icon' => 'nullable|string|max:200',
            'introduction' => 'nullable|string',
            'consultation_fee_enabled' => 'nullable|integer|in:0,1',
            'consultation_fee_default' => 'nullable|numeric',
            'consultation_fee_config' => 'nullable|array',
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
            'institution_id' => 'required|integer',
            'name' => 'required|string|max:50',
            'parent_id' => 'nullable|integer',
            'icon' => 'nullable|string|max:200',
            'introduction' => 'nullable|string',
            'consultation_fee_enabled' => 'nullable|integer|in:0,1',
            'consultation_fee_default' => 'nullable|numeric',
            'consultation_fee_config' => 'nullable|array',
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
