<?php

namespace App\Apps\CmsproPetgarden\Controllers\Home;

use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

class IndexController extends Controller
{
    protected $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    /**
     * 登录页面（已登录则根据角色跳转）
     */
    public function index()
    {
        if (Auth::check()) {
            $role = $this->roleService->getCurrentRole(Auth::id());
            if ($role) {
                return redirect($this->roleService->getHomePath($role));
            }
        }
        return view('petgarden::Home.login');
    }

    /**
     * 登录处理
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40001, $validator->errors()->first()));
        }

        $credentials = [
            'username' => $request->input('username'),
            'password' => $request->input('password'),
        ];

        if (!Auth::attempt($credentials)) {
            return response()->json(ApiResponse::error(40002, '用户名或密码错误'));
        }

        $user = Auth::user();
        $role = $this->roleService->getCurrentRole($user->id);

        if (!$role) {
            Auth::logout();
            return response()->json(ApiResponse::error(40003, '该账号未关联角色，请联系管理员'));
        }

        return response()->json(ApiResponse::success([
            'role' => $role,
            'redirect' => $this->roleService->getHomePath($role),
        ], '登录成功'));
    }

    /**
     * 注册页面
     */
    public function showRegister()
    {
        return view('petgarden::Home.register');
    }

    /**
     * 注册处理
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:30|unique:users,username',
            'password' => 'required|string|min:6|confirmed',
            'name'     => 'required|string|max:30',
            'role'     => 'required|string|in:teacher,parent,student',
            'phone'    => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(ApiResponse::error(40001, $validator->errors()->first()));
        }

        $user = User::create([
            'username' => $request->input('username'),
            'password' => Hash::make($request->input('password')),
            'nickname' => $request->input('name'),
        ]);

        $role = $request->input('role');
        $name = $request->input('name');
        $phone = $request->input('phone');

        match ($role) {
            'teacher' => \App\Apps\CmsproPetgarden\Models\Teacher::create([
                'user_id' => $user->id,
                'name'    => $name,
                'phone'   => $phone,
            ]),
            'parent' => \App\Apps\CmsproPetgarden\Models\ParentModel::create([
                'user_id' => $user->id,
                'name'    => $name,
                'phone'   => $phone,
            ]),
            'student' => \App\Apps\CmsproPetgarden\Models\Student::create([
                'user_id' => $user->id,
                'name'    => $name,
            ]),
        };

        Auth::login($user);

        return response()->json(ApiResponse::success([
            'role'     => $role,
            'redirect' => $this->roleService->getHomePath($role),
        ], '注册成功'));
    }

    /**
     * 登出
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/pet');
    }
}
