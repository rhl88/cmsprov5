<?php

namespace App\Apps\CmsproWebsite\Controllers\Home;

use App\Apps\CmsproWebsite\Models\Setting;
use Illuminate\Routing\Controller;

class AboutController extends Controller
{
    /**
     * 关于我们
     */
    public function index()
    {
        $companyInfo = Setting::getGroupSettings('company');
        $contactInfo = Setting::getGroupSettings('contact');
        $homeConfig = Setting::getGroupSettings('home');

        return view('cmsprowebsite::Home.about', compact('companyInfo', 'contactInfo', 'homeConfig'));
    }
}
