<?php

namespace App\Apps\Appstore\Controllers;

use App\Apps\Appstore\Services\MarketAppService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class AppstoreController extends Controller
{
    protected MarketAppService $service;

    public function __construct(MarketAppService $service)
    {
        $this->service = $service;
    }

    public function appIndex()
    {
        return view('appstore::apps.index');
    }

    public function appForm()
    {
        return view('appstore::apps.form', ['app' => new \stdClass()]);
    }

    public function appList(Request $request)
    {
        $result = $this->service->getApps($request->all());

        return response()->json($result);
    }

    public function appShow($id)
    {
        $result = $this->service->getApp($id);

        return response()->json($result);
    }

    public function appStore(Request $request)
    {
        $request->validate([
            'app_id' => 'required|string|max:64|regex:/^[a-zA-Z][a-zA-Z0-9_]*$/',
            'name' => 'required|string|max:100',
            'category_id' => 'nullable|integer',
        ]);

        $result = $this->service->storeApp($request->all());

        return response()->json($result);
    }

    public function appUpdate(Request $request, $id)
    {
        $result = $this->service->updateApp($id, $request->all());

        return response()->json($result);
    }

    public function appDestroy($id)
    {
        $result = $this->service->destroyApp($id);

        return response()->json($result);
    }

    public function versionIndex($appId)
    {
        return view('appstore::versions.index', ['appId' => $appId]);
    }

    public function versionList($appId)
    {
        $result = $this->service->getVersions($appId);

        return response()->json($result);
    }

    public function versionStore(Request $request)
    {
        $request->validate([
            'app_id' => 'required|string|max:64',
            'version' => 'required|string|max:32',
            'changelog' => 'nullable|string',
        ]);

        $result = $this->service->storeVersion($request->all());

        return response()->json($result);
    }

    public function versionDestroy($id)
    {
        $result = $this->service->destroyVersion($id);

        return response()->json($result);
    }

    public function versionPublish($id)
    {
        $result = $this->service->publishVersion($id);

        return response()->json($result);
    }

    public function versionUnpublish($id)
    {
        $result = $this->service->unpublishVersion($id);

        return response()->json($result);
    }

    public function categoryIndex()
    {
        return view('appstore::categories.index');
    }

    public function categoryList()
    {
        $result = $this->service->getCategories();

        return response()->json($result);
    }

    public function categoryStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'code' => 'required|string|max:50',
        ]);

        $result = $this->service->storeCategory($request->all());

        return response()->json($result);
    }

    public function categoryUpdate(Request $request, $id)
    {
        $result = $this->service->updateCategory($id, $request->all());

        return response()->json($result);
    }

    public function categoryDestroy($id)
    {
        $result = $this->service->destroyCategory($id);

        return response()->json($result);
    }

    public function uploadPackage(Request $request)
    {
        $request->validate([
            'package' => 'required|file|max:51200',
        ]);

        $file = $request->file('package');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(ApiResponse::error(40001, '仅支持 .zip 格式的应用包'));
        }

        $result = $this->service->uploadAndParsePackage($file);

        return response()->json($result);
    }

    public function publish(Request $request)
    {
        $request->validate([
            'app_id' => 'required|string|max:64|regex:/^[a-z][a-z0-9_]*$/',
            'name' => 'required|string|max:100',
            'version' => 'required|string|max:32',
        ]);

        $data = $request->all();
        $result = $this->service->publishApp($data);

        return response()->json($result);
    }

    public function reviewApp(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'review_note' => 'nullable|string',
        ]);

        $data = $request->all();
        $data['reviewer_id'] = auth('admin')->id();
        $result = $this->service->reviewApp($id, $data);

        return response()->json($result);
    }

    public function uploadVersionPackage(Request $request, $versionId)
    {
        $request->validate([
            'package' => 'required|file|max:51200',
        ]);

        $file = $request->file('package');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(ApiResponse::error(40001, '仅支持 .zip 格式的应用包'));
        }

        $result = $this->service->uploadVersionPackage($versionId, $file);

        return response()->json($result);
    }

    public function developerIndex()
    {
        return view('appstore::developers.index');
    }

    public function developerList(Request $request)
    {
        $result = $this->service->getDevelopers($request->all());

        return response()->json($result);
    }

    public function developerShow($id)
    {
        $result = $this->service->getDeveloper($id);

        return response()->json($result);
    }

    public function developerUpdate(Request $request, $id)
    {
        $result = $this->service->updateDeveloper($id, $request->all());

        return response()->json($result);
    }

    public function developerDestroy($id)
    {
        $result = $this->service->destroyDeveloper($id);

        return response()->json($result);
    }

    public function developerResetPassword(Request $request, $id)
    {
        $request->validate([
            'new_password' => 'required|string|min:6|max:50',
        ]);

        $result = $this->service->resetDeveloperPassword($id, $request->input('new_password'));

        return response()->json($result);
    }

    public function withdrawalIndex()
    {
        return view('appstore::withdrawals.index');
    }

    public function purchaseIndex()
    {
        return view('appstore::purchases.index');
    }
}
