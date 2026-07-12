<?php

namespace App\Apps\CmsproSignin\Controllers\User;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function index()
    {
        return view('cmspro.signin::User.index');
    }

    public function records()
    {
        return view('cmspro.signin::User.records');
    }
}
