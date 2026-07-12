<?php

namespace App\Apps\Cmsprohome\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HelpApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categoryIds = [5, 6];

        $query = Content::whereIn('category_id', $categoryIds)
            ->where('status', 1)
            ->with('category')
            ->orderBy('create_time', 'desc');

        $keyword = $request->input('keyword');
        if ($keyword) {
            $query->where('title', 'like', "%{$keyword}%");
        }

        $contents = $query->paginate($request->input('per_page', 12));

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'items' => $contents->items(),
                'pagination' => [
                    'total' => $contents->total(),
                    'current_page' => $contents->currentPage(),
                    'per_page' => $contents->perPage(),
                    'last_page' => $contents->lastPage(),
                ],
            ],
        ]);
    }

    public function show($id): JsonResponse
    {
        $content = Content::where('status', 1)->with('category')->find($id);

        if (!$content) {
            return response()->json(['code' => 1, 'message' => '内容不存在'], 404);
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $content]);
    }
}
