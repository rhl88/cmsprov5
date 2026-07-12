<?php

namespace App\Apps\Cmsprohome\Controllers\Api;

use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->with('category')
            ->orderBy('is_featured', 'desc')
            ->orderBy('create_time', 'desc');

        $categoryId = $request->input('category_id');
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $apps = $query->paginate($request->input('per_page', 12));

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'items' => $apps->items(),
                'pagination' => [
                    'total' => $apps->total(),
                    'current_page' => $apps->currentPage(),
                    'per_page' => $apps->perPage(),
                    'last_page' => $apps->lastPage(),
                ],
            ],
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = MarketCategory::where('status', 1)
            ->orderBy('sort', 'asc')
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $categories,
        ]);
    }

    public function show($id): JsonResponse
    {
        // 优先按 app_id（应用标识）查询，兼容纯数字 ID（旧链接）
        $query = MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->with(['category', 'versions' => function ($query) {
                $query->where('status', 1)->orderBy('create_time', 'desc');
            }]);

        if (ctype_digit((string) $id)) {
            $app = $query->find((int) $id);
        } else {
            $app = $query->where('app_id', $id)->first();
        }

        if (!$app) {
            return response()->json(['code' => 1, 'message' => '应用不存在'], 404);
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $app]);
    }
}
