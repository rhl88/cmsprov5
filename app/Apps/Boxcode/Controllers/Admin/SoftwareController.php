<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\SoftwareService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SoftwareController extends Controller
{
    protected $softwareService;

    public function __construct(SoftwareService $softwareService)
    {
        $this->softwareService = $softwareService;
    }

    public function index(Request $request)
    {
        $params = $request->only(['status', 'platform', 'category_id', 'developer_id', 'keyword', 'page', 'limit', 'sort']);
        if (empty($params['limit'])) {
            $params['limit'] = 20;
        }
        return response()->json($this->softwareService->getList($params));
    }

    public function store(Request $request)
    {
        $data = $request->all();
        return response()->json($this->softwareService->create($data));
    }

    public function show($id)
    {
        return response()->json($this->softwareService->getById($id));
    }

    public function update(Request $request, $id)
    {
        $data = $request->all();
        return response()->json($this->softwareService->update($id, $data));
    }

    public function destroy($id)
    {
        return response()->json($this->softwareService->destroy($id));
    }

    public function review(Request $request, $id)
    {
        $status = $request->input('status');
        $note = $request->input('review_note', '');
        return response()->json($this->softwareService->review($id, $status, $note));
    }

    public function batchReview(Request $request)
    {
        $ids = $request->input('ids', []);
        $status = $request->input('status');
        $note = $request->input('review_note', '');
        return response()->json($this->softwareService->batchReview($ids, $status, $note));
    }
}
