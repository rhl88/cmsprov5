<?php

namespace App\Apps\CmsproWebsite\Controllers\Api;

use App\Apps\CmsproWebsite\Services\SettingService;
use Illuminate\Routing\Controller;

class SettingApiController extends Controller
{
    protected $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    public function index()
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->settingService->getAllGrouped(),
        ]);
    }

    public function getGroup(string $group)
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->settingService->getGroup($group),
        ]);
    }
}
