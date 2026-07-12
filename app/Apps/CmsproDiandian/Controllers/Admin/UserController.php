<?php

namespace App\Apps\CmsproDiandian\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproDiandian\Models\GameUser;
use App\Apps\CmsproDiandian\Models\GameState;
use App\Apps\CmsproDiandian\Models\StarState;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * 返回用户管理页面
     */
    public function index()
    {
        return view('cmspro.diandian::Admin.users.index');
    }

    /**
     * 用户列表API（Layui table格式）
     */
    public function apiList(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $query = GameUser::with('gameState');

        // 搜索：按用户名或手机号
        if ($request->filled('searchKey')) {
            $searchKey = $request->input('searchKey');
            $query->where(function ($q) use ($searchKey) {
                $q->where('username', 'like', "%{$searchKey}%")
                    ->orWhere('phone', 'like', "%{$searchKey}%");
            });
        }

        $users = $query->orderBy('id', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $users->total(),
            'data' => $users->items(),
        ]);
    }

    /**
     * 添加用户
     */
    public function apiStore(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:50|unique:app_cmspro_diandian_users,username',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'initial_star' => 'nullable|integer',
            'initial_score' => 'nullable|integer',
            'initial_level' => 'nullable|integer',
        ], [
            'username.required' => '用户名不能为空',
            'username.unique' => '用户名已存在',
            'password.required' => '密码不能为空',
            'password.min' => '密码至少6位',
        ]);

        $user = GameUser::create([
            'username' => $validated['username'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? '',
            'status' => 1,
        ]);

        // 创建游戏状态
        GameState::create([
            'user_id' => $user->id,
            'score' => $validated['initial_score'] ?? 0,
            'star' => $validated['initial_star'] ?? 100,
            'max_level' => $validated['initial_level'] ?? 1,
            'auto_speed' => 0,
            'luck_time' => 0,
            'audio' => 1,
            'vibrate' => 1,
            'status' => 1,
        ]);

        // 创建星球状态
        StarState::create([
            'user_id' => $user->id,
            'star_data' => json_encode([]),
            'status' => 1,
        ]);

        return response()->json(['code' => 0, 'msg' => '用户创建成功', 'data' => $user->load('gameState')]);
    }

    /**
     * 获取用户详情
     */
    public function apiShow($id)
    {
        $user = GameUser::with(['gameState', 'starState'])->findOrFail($id);

        return response()->json(['code' => 0, 'msg' => '', 'data' => $user]);
    }

    /**
     * 编辑用户
     */
    public function apiUpdate(Request $request, $id)
    {
        $user = GameUser::findOrFail($id);

        $validated = $request->validate([
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6',
            'status' => 'nullable|integer|in:0,1',
        ], [
            'password.min' => '密码至少6位',
            'status.in' => '状态值无效',
        ]);

        $updateData = [];
        if (array_key_exists('phone', $validated)) {
            $updateData['phone'] = $validated['phone'];
        }
        if (!empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }
        if (array_key_exists('status', $validated)) {
            $updateData['status'] = $validated['status'];
        }

        if (!empty($updateData)) {
            $user->update($updateData);
        }

        return response()->json(['code' => 0, 'msg' => '用户更新成功', 'data' => $user->fresh()]);
    }

    /**
     * 删除用户（级联删除gameState和starState）
     */
    public function apiDestroy($id)
    {
        $user = GameUser::findOrFail($id);

        // 级联删除关联状态
        GameState::where('user_id', $id)->delete();
        StarState::where('user_id', $id)->delete();

        $user->delete();

        return response()->json(['code' => 0, 'msg' => '用户删除成功']);
    }
}
