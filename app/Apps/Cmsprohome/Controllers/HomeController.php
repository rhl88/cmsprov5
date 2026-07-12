<?php

namespace App\Apps\Cmsprohome\Controllers;

use Illuminate\Routing\Controller;

class HomeController extends Controller
{
    public function index()
    {
        return view('cmsprohome::index');
    }

    public function about()
    {
        return view('cmsprohome::about');
    }
}
