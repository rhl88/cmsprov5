<?php

namespace App\Apps\Points\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function typeIndex()
    {
        return view('points::Admin.points_type.index');
    }

    public function typeForm()
    {
        return view('points::Admin.points_type.form');
    }

    public function ruleIndex()
    {
        return view('points::Admin.rule.index');
    }

    public function ruleForm()
    {
        return view('points::Admin.rule.form');
    }

    public function accountIndex()
    {
        return view('points::Admin.account.index');
    }

    public function accountAdjust()
    {
        return view('points::Admin.account.adjust');
    }

    public function transactionIndex()
    {
        return view('points::Admin.transaction.index');
    }

    public function sourceChannelIndex()
    {
        return view('points::Admin.source_channel.index');
    }
}
