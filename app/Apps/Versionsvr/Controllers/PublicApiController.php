<?php

namespace App\Apps\Versionsvr\Controllers;

use App\Apps\Versionsvr\Models\SystemVersion;
use App\Apps\Versionsvr\Services\VersionService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class PublicApiController
{
    protected VersionService $service;

    public function __construct(VersionService $service)
    {
        $this->service = $service;
    }

    public function latest()
    {
        $version = SystemVersion::getLatestPublished();

        if (!$version) {
            return response()->json(ApiResponse::error(50006, '暂无已发布版本'));
        }

        $data = [
            'version' => $version->to_version,
            'build' => $version->build,
            'changelog' => $version->changelog,
            'release_date' => $version->create_time,
            'require' => [
                'php' => $version->require_php,
            ],
        ];

        return response()->json(ApiResponse::success($data));
    }

    public function steps(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        if (!$from || !$to) {
            return response()->json(ApiResponse::error(40001, '缺少 from 或 to 参数'));
        }

        $steps = SystemVersion::calculateUpgradePath($from, $to);

        $data = collect($steps)->map(function ($step) {
            return [
                'from_version' => $step->from_version,
                'to_version' => $step->to_version,
                'build' => $step->build,
                'changelog' => $step->changelog,
                'download_url' => config('app.url') . '/api/versionsvr/download/' . $step->from_version . '/to/' . $step->to_version,
            ];
        })->toArray();

        return response()->json(ApiResponse::success($data));
    }

    public function download($from, $to)
    {
        return $this->service->downloadPackage($from, $to);
    }

    /**
     * 下载程序包（完整系统安装包）
     */
    public function downloadProgram($toVersion)
    {
        return $this->service->downloadProgramPackage($toVersion);
    }
}
