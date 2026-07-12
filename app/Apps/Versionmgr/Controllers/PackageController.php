<?php

namespace App\Apps\Versionmgr\Controllers;

use App\Apps\Versionmgr\Services\PackageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    protected PackageService $packageService;

    public function __construct(PackageService $packageService)
    {
        $this->packageService = $packageService;
    }

    public function index()
    {
        return view('versionmgr::package.index');
    }

    public function upload()
    {
        return view('versionmgr::package.upload');
    }

    public function list(Request $request)
    {
        return response()->json(
            $this->packageService->getPackageList($request->all())
        );
    }

    public function doUpload(Request $request)
    {
        $request->validate([
            'package' => 'required|file|mimes:zip|max:102400',
        ]);

        return response()->json(
            $this->packageService->uploadPackage($request->file('package'))
        );
    }

    public function delete(int $id)
    {
        return response()->json($this->packageService->deletePackage($id));
    }
}
