<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\MessageTemplate;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class MessageTemplateController
{
    public function index(Request $request)
    {
        $query = MessageTemplate::orderBy('create_time', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('template_type')) {
            $query->where('template_type', $request->input('template_type'));
        }

        $perPage = min($request->input('per_page', 15), 50);
        $paginator = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }

    public function store(Request $request)
    {
        $request->validate([
            'template_code' => 'required|string|max:50|unique:app_unilogin_message_templates,template_code',
            'template_name' => 'required|string|max:100',
            'template_type' => 'required|integer|in:1,2',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $template = MessageTemplate::create($request->all());

            return response()->json(ApiResponse::success($template, '创建成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function update(Request $request, string $id)
    {
        $template = MessageTemplate::find($id);

        if (!$template) {
            return response()->json(ApiResponse::error(40001, '模板不存在'));
        }

        $request->validate([
            'template_name' => 'nullable|string|max:100',
            'template_type' => 'nullable|integer|in:1,2',
            'subject' => 'nullable|string|max:255',
            'content' => 'nullable|string',
            'variables' => 'nullable|array',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $template->fill($request->all());
        $template->save();

        return response()->json(ApiResponse::success($template, '更新成功'));
    }

    public function destroy(string $id)
    {
        $template = MessageTemplate::find($id);

        if (!$template) {
            return response()->json(ApiResponse::error(40001, '模板不存在'));
        }

        $template->delete();

        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
