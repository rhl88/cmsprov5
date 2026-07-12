<?php

namespace App\Apps\CmsproDiandian\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\LevelConfig;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    /**
     * 返回等级管理页面
     */
    public function index()
    {
        return view('cmspro.diandian::Admin.levels.index');
    }

    /**
     * 等级列表API（Layui table格式）
     */
    public function apiList(Request $request)
    {
        $levels = LevelConfig::orderBy('level_id', 'asc')->get();

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $levels->count(),
            'data' => $levels,
        ]);
    }

    /**
     * 添加等级
     */
    public function apiStore(Request $request)
    {
        $validated = $request->validate([
            'level_id' => 'required|integer|unique:app_cmspro_diandian_level_config,level_id',
            'name' => 'required|string|max:50',
            'scale' => 'required|numeric',
            'score' => 'required|integer',
            'output' => 'required|integer',
            'jump_prob' => 'nullable|numeric|min:0|max:1',
            'color' => 'nullable|string|max:20',
        ], [
            'level_id.required' => '等级ID不能为空',
            'level_id.unique' => '等级ID已存在',
            'name.required' => '等级名称不能为空',
            'scale.required' => '缩放比例不能为空',
            'score.required' => '分数不能为空',
            'output.required' => '产出不能为空',
            'jump_prob.min' => '跳跃概率不能小于0',
            'jump_prob.max' => '跳跃概率不能大于1',
        ]);

        $level = LevelConfig::create([
            'level_id' => $validated['level_id'],
            'name' => $validated['name'],
            'scale' => $validated['scale'],
            'score' => $validated['score'],
            'output' => $validated['output'],
            'jump_prob' => $validated['jump_prob'] ?? 0,
            'color' => $validated['color'] ?? '',
            'status' => 1,
        ]);

        return response()->json(['code' => 0, 'msg' => '等级创建成功', 'data' => $level]);
    }

    /**
     * 编辑等级
     */
    public function apiUpdate(Request $request, $id)
    {
        $level = LevelConfig::findOrFail($id);

        $validated = $request->validate([
            'name' => 'nullable|string|max:50',
            'scale' => 'nullable|numeric',
            'score' => 'nullable|integer',
            'output' => 'nullable|integer',
            'jump_prob' => 'nullable|numeric|min:0|max:1',
            'color' => 'nullable|string|max:20',
        ], [
            'jump_prob.min' => '跳跃概率不能小于0',
            'jump_prob.max' => '跳跃概率不能大于1',
        ]);

        $level->update(array_filter($validated, fn($v) => !is_null($v)));

        return response()->json(['code' => 0, 'msg' => '等级更新成功', 'data' => $level->fresh()]);
    }

    /**
     * 删除等级
     */
    public function apiDestroy($id)
    {
        $level = LevelConfig::findOrFail($id);
        $level->delete();

        return response()->json(['code' => 0, 'msg' => '等级删除成功']);
    }
}
