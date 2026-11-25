<?php

namespace App\Http\Requests\Content;

use App\Enums\ContentTagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContentTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 名称首尾空白会影响逗号分隔存储的整项匹配，入库前统一去除
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', Rule::in(ContentTagType::values())],
            'name' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:255',
            'sort' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => '标签类型',
            'name' => '标签名称',
            'description' => '说明',
            'sort' => '排序',
            'status' => '状态',
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => '标签类型无效',
            'name.max' => '标签名称不能超过50个字符',
            'description.max' => '说明不能超过255个字符',
            'sort.min' => '排序值不能小于0',
            'status.in' => '状态值无效',
        ];
    }
}
