<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use App\Apps\Boxcode\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class UploadController extends Controller
{
    protected FileUploadService $uploadService;

    public function __construct(FileUploadService $uploadService)
    {
        $this->uploadService = $uploadService;
    }

    /**
     * 上传软件图标
     */
    public function uploadIcon(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,gif,webp,svg|max:2048',
        ]);

        return response()->json($this->uploadService->uploadIcon($request->file('file')));
    }

    /**
     * 上传软件截图
     */
    public function uploadScreenshots(Request $request)
    {
        $request->validate([
            'files' => 'required|array|max:10',
            'files.*' => 'image|mimes:jpg,jpeg,png,gif,webp|max:5120',
        ]);

        return response()->json($this->uploadService->uploadScreenshots($request->file('files')));
    }

    /**
     * 上传版本文件
     */
    public function uploadVersionFile(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:102400',
        ]);

        return response()->json($this->uploadService->uploadVersionFile($request->file('file')));
    }
}
