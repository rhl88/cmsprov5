<?php

namespace App\Apps\Cmsprohome\Controllers;

use Illuminate\Routing\Controller;

class LicenseController extends Controller
{
    public function index()
    {
        return view('cmsprohome::license');
    }
}
