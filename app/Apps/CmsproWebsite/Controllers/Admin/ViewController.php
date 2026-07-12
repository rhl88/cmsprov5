<?php

namespace App\Apps\CmsproWebsite\Controllers\Admin;

use App\Apps\CmsproWebsite\Models\Message;
use App\Http\Controllers\Controller;

class ViewController extends Controller
{
    /**
     * 留言管理列表页
     */
    public function messageIndex()
    {
        return view('cmsprowebsite::admin.messages.index');
    }

    /**
     * 网站设置页
     */
    public function settingIndex()
    {
        return view('cmsprowebsite::admin.settings.index');
    }
}
