<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $userId = $this->route('id');

        return [
            'name' => 'required|string|max:50',
            'email' => 'nullable|email|max:100|unique:admin_users,email,'.$userId,
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6|max:20',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'exists:admin_roles,id',
        ];
    }

    public function attributes()
    {
        return [
            'name' => '姓名',
            'email' => '邮箱',
            'phone' => '手机号',
            'avatar' => '头像',
            'password' => '密码',
            'role_ids' => '角色',
        ];
    }
}
