<?php

namespace App\Apps\CmsproSignin\Controllers\Admin;

use App\Apps\CmsproSignin\Services\SignInService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RecordController extends Controller
{
    protected $service;

    public function __construct(SignInService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(
            $this->service->getRecordList($request->all())
        );
    }
}
