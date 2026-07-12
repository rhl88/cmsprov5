<?php

namespace App\Apps\CmsproBangfan\Controllers\HomeApi;

use App\Apps\CmsproBangfan\Models\Project;
use Illuminate\Routing\Controller;
use Illuminate\Http\JsonResponse;

class ProjectApiController extends Controller
{
    /**
     * 获取项目列表（公开API）
     */
    public function index(): JsonResponse
    {
        $projects = Project::orderBy('sort', 'asc')
            ->orderBy('create_time', 'asc')
            ->get()
            ->map(function ($project) {
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'pinyin' => $project->pinyin,
                    'domain' => $project->domain,
                    'tagline' => $project->tagline,
                    'description' => $project->description,
                    'href' => $project->href,
                    'icon' => $project->icon,
                    'platforms' => $project->platforms,
                    'status' => $project->status === Project::STATUS_LIVE ? 'live' : 'soon',
                    'featured' => (bool) $project->featured,
                    'sort' => $project->sort,
                    'create_time' => $project->create_time?->format('Y-m-d H:i:s'),
                    'update_time' => $project->update_time?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $projects,
            'timestamp' => time(),
        ]);
    }
}
