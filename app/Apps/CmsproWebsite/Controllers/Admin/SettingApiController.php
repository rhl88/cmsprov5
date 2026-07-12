<?php

namespace App\Apps\CmsproWebsite\Controllers\Admin;

use App\Apps\CmsproWebsite\Services\SettingService;
use App\Models\ContentCategory;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SettingApiController extends Controller
{
    protected $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    /**
     * 获取所有配置
     */
    public function index()
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->settingService->getAllGrouped(),
        ]);
    }

    /**
     * 获取指定配置组
     */
    public function getGroup(string $group)
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->settingService->getGroup($group),
        ]);
    }

    /**
     * 保存配置组
     */
    public function saveGroup(Request $request, string $group)
    {
        $data = $request->all();
        return response()->json($this->settingService->saveGroup($group, $data));
    }

    /**
     * 获取内容分类树（用于产品/新闻配置选择）
     */
    public function categories()
    {
        // 获取所有启用的顶级分类及其子分类
        $categories = ContentCategory::with(['children' => function ($query) {
            $query->where('status', 1)->orderBy('sort', 'asc');
        }])
            ->where('parent_id', 0)
            ->where('status', 1)
            ->orderBy('sort', 'asc')
            ->get()
            ->map(function ($cat) {
                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'children' => $cat->children->map(fn($c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                    ])->toArray(),
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $categories,
        ]);
    }
}
