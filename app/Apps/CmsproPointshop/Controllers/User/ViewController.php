<?php

namespace App\Apps\CmsproPointshop\Controllers\User;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function index()
    {
        return view('cmspro.pointshop::User.goods.index');
    }

    public function detail()
    {
        return view('cmspro.pointshop::User.goods.detail');
    }

    public function orders()
    {
        return view('cmspro.pointshop::User.order.index');
    }

    public function orderDetail()
    {
        return view('cmspro.pointshop::User.order.detail');
    }
}
