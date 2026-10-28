<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        // 个人中心仅修改本人资料，邮箱唯一性校验需排除当前登录账号
        $userId = $this->user('admin')->id;

        return [
            'name' => 'required|string|max:50',
            'email' => 'nullable|email|max:100|unique:admin_users,email,'.$userId,
            'phone' => 'nullable|string|max:20',
        ];
    }

    public function attributes()
    {
        return [
            'name' => '姓名',
            'email' => '邮箱',
            'phone' => '手机号',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => ':attribute不能为空',
            'name.max' => ':attribute不能超过:max个字符',
            'email.email' => ':attribute格式不正确',
            'email.unique' => ':attribute已存在，请更换',
            'email.max' => ':attribute不能超过:max个字符',
            'phone.max' => ':attribute不能超过:max个字符',
        ];
    }
}