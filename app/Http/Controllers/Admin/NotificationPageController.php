<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/**
 * 通知中心页面（Blade 视图，顶栏铃铛「查看全部」入口）。
 */
class NotificationPageController extends Controller
{
    public function index()
    {
        return view('admin.notifications.index');
    }
}
