<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'username' => 'required|string|max:50|unique:admin_users,username',
            'password' => 'required|string|min:6|max:20',
            'name' => 'required|string|max:50',
            'email' => 'nullable|email|max:100|unique:admin_users,email',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|string|max:255',
            'status' => 'nullable|in:0,1',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'exists:admin_roles,id',
        ];
    }

    public function attributes()
    {
        return [
            'username' => '用户名',
            'password' => '密码',
            'name' => '姓名',
            'email' => '邮箱',
            'phone' => '手机号',
            'avatar' => '头像',
            'status' => '状态',
            'role_ids' => '角色',
        ];
    }
}
