<?php

namespace App\Apps\Payclient\Controllers\Home;

use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    public function index()
    {
        return view('payclient::Home.index');
    }

    public function guide()
    {
        return view('payclient::Home.guide');
    }
}
