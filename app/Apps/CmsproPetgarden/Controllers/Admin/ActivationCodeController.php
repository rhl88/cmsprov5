<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ActivationCode;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class ActivationCodeController extends Controller
{
    /**
     * 激活码列表
     */
    public function index(Request $request)
    {
        $query = ActivationCode::query();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('keyword')) {
            $query->where('code', 'like', "%{$request->input('keyword')}%");
        }

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 批量生成激活码
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|string|in:student,parent,teacher',
            'count' => 'required|integer|min:1|max:100',
            'expire_time' => 'nullable|date',
        ]);

        $codes = [];
        for ($i = 0; $i < $data['count']; $i++) {
            $codes[] = ActivationCode::create([
                'code' => strtoupper(Str::random(16)),
                'type' => $data['type'],
                'status' => 'unused',
                'expire_time' => $data['expire_time'] ?? null,
                'generated_by' => $request->user()->id ?? null,
            ]);
        }

        return response()->json(ApiResponse::success($codes, "成功生成{$data['count']}个激活码"));
    }

    /**
     * 激活码详情
     */
    public function show(int $id)
    {
        $code = ActivationCode::find($id);
        if (!$code) {
            return response()->json(ApiResponse::error(40401, '激活码不存在'));
        }
        return response()->json(ApiResponse::success($code));
    }

    /**
     * 删除激活码
     */
    public function destroy(int $id)
    {
        $code = ActivationCode::find($id);
        if (!$code) {
            return response()->json(ApiResponse::error(40401, '激活码不存在'));
        }

        $code->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 批量删除激活码
     */
    public function batchDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        ActivationCode::whereIn('id', $data['ids'])->delete();
        return response()->json(ApiResponse::success(null, '批量删除成功'));
    }
}
