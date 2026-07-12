<?php

namespace App\Apps\CmsproSignin\Controllers\Admin;

use App\Apps\CmsproSignin\Services\ExtensionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ExtensionController extends Controller
{
    protected $service;

    public function __construct(ExtensionService $service)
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

    public function show(int $id)
    {
        return response()->json($this->service->show($id));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:255',
            'config' => 'nullable|array',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        return response()->json($this->service->update($id, $data));
    }

    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        return response()->json($this->service->updateStatus($id, $data['status']));
    }
}
