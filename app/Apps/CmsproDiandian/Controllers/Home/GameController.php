<?php

namespace App\Apps\CmsproDiandian\Controllers\Home;

use App\Http\Controllers\Controller;

class GameController extends Controller
{
    /**
     * 登录页
     */
    public function login()
    {
        return view('cmspro.diandian::Home.login');
    }

    /**
     * 游戏主页面
     */
    public function game()
    {
        return view('cmspro.diandian::Home.game');
    }
}
