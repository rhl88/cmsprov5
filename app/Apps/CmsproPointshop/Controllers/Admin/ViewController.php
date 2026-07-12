<?php

namespace App\Apps\CmsproPointshop\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function categoryIndex()
    {
        return view('cmspro.pointshop::Admin.category.index');
    }

    public function categoryForm()
    {
        return view('cmspro.pointshop::Admin.category.form');
    }

    public function goodsIndex()
    {
        return view('cmspro.pointshop::Admin.goods.index');
    }

    public function goodsForm()
    {
        return view('cmspro.pointshop::Admin.goods.form');
    }

    public function virtualItemIndex()
    {
        return view('cmspro.pointshop::Admin.virtual_item.index');
    }

    public function virtualItemForm()
    {
        return view('cmspro.pointshop::Admin.virtual_item.form');
    }

    public function virtualItemImport()
    {
        return view('cmspro.pointshop::Admin.virtual_item.import');
    }

    public function orderIndex()
    {
        return view('cmspro.pointshop::Admin.order.index');
    }

    public function orderDetail()
    {
        return view('cmspro.pointshop::Admin.order.detail');
    }
}
