<?php

namespace App\Apps\CmsproDeepseek2api\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function index()
    {
        return view('cmspro.deepseek2api::Admin.index');
    }

    public function settings()
    {
        return view('cmspro.deepseek2api::Admin.settings');
    }

    public function models()
    {
        return view('cmspro.deepseek2api::Admin.models');
    }

    public function logs()
    {
        return view('cmspro.deepseek2api::Admin.logs');
    }

    public function sessions()
    {
        return view('cmspro.deepseek2api::Admin.sessions');
    }
}