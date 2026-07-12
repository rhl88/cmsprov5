<?php

namespace App\Apps\CmsproAppointment\Controllers\Admin;

use App\Apps\CmsproAppointment\Services\InstitutionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InstitutionController extends Controller
{
    protected $service;

    public function __construct(InstitutionService $service)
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
            'short_name' => 'nullable|string|max:30',
            'type' => 'required|integer',
            'level' => 'nullable|string|max:20',
            'province' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:20',
            'region_code' => 'nullable|string|max:9',
            'street_code' => 'nullable|string|max:9',
            'address' => 'nullable|string|max:200',
            'longitude' => 'nullable|numeric',
            'latitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'logo' => 'nullable|string|max:200',
            'images' => 'nullable|array',
            'introduction' => 'nullable|string',
            'is_featured' => 'nullable|integer|in:0,1',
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
            'name' => 'sometimes|required|string|max:100',
            'short_name' => 'nullable|string|max:30',
            'type' => 'sometimes|required|integer',
            'level' => 'nullable|string|max:20',
            'province' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:20',
            'region_code' => 'nullable|string|max:9',
            'street_code' => 'nullable|string|max:9',
            'address' => 'nullable|string|max:200',
            'longitude' => 'nullable|numeric',
            'latitude' => 'nullable|numeric',
            'phone' => 'nullable|string|max:20',
            'logo' => 'nullable|string|max:200',
            'images' => 'nullable|array',
            'introduction' => 'nullable|string',
            'is_featured' => 'nullable|integer|in:0,1',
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
