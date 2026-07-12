<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\DeveloperService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DeveloperController extends Controller
{
    protected $developerService;

    public function __construct(DeveloperService $developerService)
    {
        $this->developerService = $developerService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['status', 'keyword', 'page', 'limit']);
        return response()->json($this->developerService->getList($params));
    }

    public function store(Request $request)
    {
        $data = $request->only(['name', 'slug', 'avatar', 'bio', 'type', 'website', 'status', 'user_id']);
        return response()->json($this->developerService->create($data));
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['name', 'slug', 'avatar', 'bio', 'type', 'website', 'status', 'user_id']);
        return response()->json($this->developerService->update($id, $data));
    }

    public function destroy($id)
    {
        return response()->json($this->developerService->destroy($id));
    }

    public function review(Request $request, $id)
    {
        $status = $request->input('status');
        $note = $request->input('note', '');
        return response()->json($this->developerService->review($id, $status, $note));
    }
}
