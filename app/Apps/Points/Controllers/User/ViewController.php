<?php

namespace App\Apps\Points\Controllers\User;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function index()
    {
        return view('points::User.account.index');
    }

    public function transactions()
    {
        return view('points::User.transaction.index');
    }
}
