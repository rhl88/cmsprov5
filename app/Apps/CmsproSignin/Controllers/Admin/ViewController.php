<?php

namespace App\Apps\CmsproSignin\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function recordIndex()
    {
        return view('cmspro.signin::Admin.record.index');
    }

    public function rewardIndex()
    {
        return view('cmspro.signin::Admin.reward.index');
    }

    public function rewardForm()
    {
        return view('cmspro.signin::Admin.reward.form');
    }

    public function extensionIndex()
    {
        return view('cmspro.signin::Admin.extension.index');
    }

    public function extensionDetail()
    {
        return view('cmspro.signin::Admin.extension.detail');
    }

    public function treasureIndex()
    {
        return view('cmspro.signin::Admin.treasure.index');
    }

    public function treasureForm()
    {
        return view('cmspro.signin::Admin.treasure.form');
    }

    public function slotIndex()
    {
        return view('cmspro.signin::Admin.slot.index');
    }

    public function slotForm()
    {
        return view('cmspro.signin::Admin.slot.form');
    }
}
