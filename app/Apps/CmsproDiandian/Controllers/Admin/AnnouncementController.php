<?php

namespace App\Apps\CmsproDiandian\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\GameConfig;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    /**
     * 返回公告管理页面
     */
    public function index()
    {
        return view('cmspro.diandian::Admin.announcements.index');
    }

    /**
     * 获取公告内容
     */
    public function apiShow()
    {
        $announcement = GameConfig::getValue('announcement', ['content' => '']);

        return response()->json(['code' => 0, 'msg' => '', 'data' => $announcement]);
    }

    /**
     * 保存公告内容
     */
    public function apiSave(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string',
        ], [
            'content.required' => '公告内容不能为空',
        ]);

        GameConfig::setValue('announcement', ['content' => $validated['content']]);

        return response()->json(['code' => 0, 'msg' => '公告保存成功']);
    }

    /**
     * 获取游戏介绍
     */
    public function apiGameIntro()
    {
        $intro = GameConfig::getValue('game_intro', ['content' => '']);

        return response()->json(['code' => 0, 'msg' => '', 'data' => $intro]);
    }

    /**
     * 保存游戏介绍
     */
    public function apiSaveGameIntro(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required|string',
        ], [
            'content.required' => '游戏介绍内容不能为空',
        ]);

        GameConfig::setValue('game_intro', ['content' => $validated['content']]);

        return response()->json(['code' => 0, 'msg' => '游戏介绍保存成功']);
    }
}
