<?php

namespace App\Apps\CmsproAidev\Controllers\Admin;

use App\Apps\CmsproAidev\Services\AidevService;
use Illuminate\Routing\Controller;

class AidevController extends Controller
{
    public function __construct(protected AidevService $aidevService) {}

    public function index()
    {
        if (!$this->aidevService->isConfigured()) {
            return view('cmspro.aidev::Admin.not-configured');
        }
        return view('cmspro.aidev::Admin.index');
    }

    public function manage()
    {
        return view('cmspro.aidev::Admin.manage');
    }

    public function models()
    {
        return view('cmspro.aidev::Admin.models');
    }
}
