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
            'username' => 'nullable|string|max:50|unique:admin_users,username,'.$userId,
            'email' => 'nullable|email|max:100|unique:admin_users,email,'.$userId,
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6|max:20',
            'role_id' => 'nullable|integer|exists:admin_roles,id',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'exists:admin_roles,id',
            'ext_fields' => 'nullable|array',
        ];
    }

    public function attributes()
    {
        return [
            'name' => '姓名',
            'username' => '用户名',
            'email' => '邮箱',
            'phone' => '手机号',
            'avatar' => '头像',
            'password' => '密码',
            'role_ids' => '角色',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => ':attribute不能为空',
            'name.max' => ':attribute不能超过:max个字符',
            'username.unique' => ':attribute已存在，请更换',
            'username.max' => ':attribute不能超过:max个字符',
            'email.email' => ':attribute格式不正确',
            'email.unique' => ':attribute已存在，请更换',
            'email.max' => ':attribute不能超过:max个字符',
            'phone.max' => ':attribute不能超过:max个字符',
            'password.min' => ':attribute不能少于:min个字符',
            'password.max' => ':attribute不能超过:max个字符',
            'role_id.exists' => '所选:attribute不存在',
            'role_ids.*.exists' => '所选:attribute不存在',
        ];
    }
}
