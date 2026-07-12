<?php

namespace App\Apps\Versionsvr\Controllers;

use App\Apps\Versionsvr\Services\VersionService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    protected VersionService $service;

    public function __construct(VersionService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        return view('versionsvr::versions.index');
    }

    public function apiList(Request $request)
    {
        $result = $this->service->getVersions($request->all());

        return response()->json($result);
    }

    public function store(Request $request)
    {
        $request->validate([
            'from_version' => 'required|string|max:20',
            'to_version' => 'required|string|max:20',
            'build' => 'required|string|max:20',
            'changelog' => 'nullable|string',
            'require_php' => 'nullable|string|max:20',
            'require_cmspro' => 'nullable|string|max:20',
            'package_path' => 'nullable|string|max:500',
            'package_size' => 'nullable|integer',
            'checksum' => 'nullable|string|max:100',
            'program_package_path' => 'nullable|string|max:500',
            'program_package_size' => 'nullable|integer',
        ]);

        $result = $this->service->storeVersion($request->all());

        return response()->json($result);
    }

    public function update(Request $request, $id)
    {
        $result = $this->service->updateVersion($id, $request->all());

        return response()->json($result);
    }

    public function destroy($id)
    {
        $result = $this->service->destroyVersion($id);

        return response()->json($result);
    }

    public function publish($id)
    {
        $result = $this->service->publishVersion($id);

        return response()->json($result);
    }

    public function unpublish($id)
    {
        $result = $this->service->unpublishVersion($id);

        return response()->json($result);
    }

    public function uploadPackage(Request $request)
    {
        $request->validate([
            'package_file' => 'required|file|max:102400',
            'from_version' => 'required|string|max:20',
            'to_version' => 'required|string|max:20',
        ]);

        $file = $request->file('package_file');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(ApiResponse::error(40001, '仅支持 .zip 格式的升级包'));
        }

        $result = $this->service->uploadPackage(
            $file,
            $request->input('from_version'),
            $request->input('to_version')
        );

        return response()->json($result);
    }

    /**
     * 上传程序包（完整系统安装包）
     */
    public function uploadProgramPackage(Request $request)
    {
        $request->validate([
            'program_file' => 'required|file|max:512000',
            'to_version' => 'required|string|max:20',
        ]);

        $file = $request->file('program_file');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(ApiResponse::error(40001, '仅支持 .zip 格式的程序包'));
        }

        $result = $this->service->uploadProgramPackage(
            $file,
            $request->input('to_version')
        );

        return response()->json($result);
    }
}
