<?php

namespace App\Apps\Boxcode\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function index()
    {
        return view('boxcode::admin.index');
    }

    public function softwareIndex()
    {
        return view('boxcode::admin.software.index');
    }

    public function softwareForm()
    {
        return view('boxcode::admin.software.form');
    }

    public function categoryIndex()
    {
        return view('boxcode::admin.category.index');
    }

    public function tagIndex()
    {
        return view('boxcode::admin.tag.index');
    }

    public function developerIndex()
    {
        return view('boxcode::admin.developer.index');
    }

    public function reviewIndex()
    {
        return view('boxcode::admin.review.index');
    }

    public function reportIndex()
    {
        return view('boxcode::admin.report.index');
    }

    public function appealIndex()
    {
        return view('boxcode::admin.appeal.index');
    }

    public function notificationIndex()
    {
        return view('boxcode::admin.notification.index');
    }

    public function filterOptionIndex()
    {
        return view('boxcode::admin.filter-option.index');
    }
}
