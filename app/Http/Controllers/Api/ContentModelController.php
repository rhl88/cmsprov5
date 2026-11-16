<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Content\StoreContentModelRequest;
use App\Http\Requests\Content\UpdateContentModelRequest;
use App\Http\Responses\ApiResponse;
use App\Services\ContentModelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContentModelController extends Controller
{
    protected $modelService;

    public function __construct(ContentModelService $modelService)
    {
        $this->modelService = $modelService;
    }

    public function index(Request $request)
    {
        $result = $this->modelService->index($request->all());

        return response()->json($result);
    }

    public function store(StoreContentModelRequest $request)
    {
        $result = $this->modelService->store($request->validated());

        return response()->json($result);
    }

    public function show($id)
    {
        $result = $this->modelService->show((int) $id);

        return response()->json($result);
    }

    public function update(UpdateContentModelRequest $request, $id)
    {
        $result = $this->modelService->update($id, $request->validated());

        return response()->json($result);
    }

    public function destroy($id)
    {
        $result = $this->modelService->destroy($id);

        return response()->json($result);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:0,1',
        ]);

        $result = $this->modelService->updateStatus($id, $request->status);

        return response()->json($result);
    }

    public function saveSort(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
            'sorts' => 'required|array',
            'sorts.*' => 'integer',
        ]);

        $result = $this->modelService->saveSort($request->ids, $request->sorts);

        return response()->json($result);
    }

    /**
     * 导出模型配置文件
     */
    public function export($id)
    {
        $result = $this->modelService->export((int) $id);

        if ($result['code'] !== 0) {
            return response()->json($result);
        }

        $payload = $result['data'];
        $filename = 'content_model_'.$payload['model']['alias'].'_'.date('YmdHis').'.json';

        return response()->json($payload, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * 导入模型配置文件，新建模型
     */
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:2048',
            'alias' => 'nullable|string|max:40',
        ]);

        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40208, $validator->errors()->first()));
        }

        $payload = $this->readImportFile($request->file('file'));

        if ($payload === null) {
            return response()->json(ApiResponse::error(40207, '文件内容不是有效的 JSON'));
        }

        $result = $this->modelService->import($payload, $request->input('alias'));

        return response()->json($result);
    }

    /**
     * 导入模型配置文件，覆盖更新指定模型
     */
    public function importInto(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40208, $validator->errors()->first()));
        }

        $payload = $this->readImportFile($request->file('file'));

        if ($payload === null) {
            return response()->json(ApiResponse::error(40207, '文件内容不是有效的 JSON'));
        }

        $result = $this->modelService->importInto((int) $id, $payload);

        return response()->json($result);
    }

    /**
     * 读取并解析上传的模型配置文件
     */
    protected function readImportFile($file): ?array
    {
        $content = $file ? file_get_contents($file->getRealPath()) : false;

        if ($content === false) {
            return null;
        }

        $payload = json_decode($content, true);

        return is_array($payload) ? $payload : null;
    }
}
