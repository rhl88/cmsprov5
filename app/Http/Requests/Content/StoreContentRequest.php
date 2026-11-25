<?php

namespace App\Http\Requests\Content;

use Illuminate\Foundation\Http\FormRequest;

class StoreContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'required|integer|exists:content_categories,id',
            'title' => 'required|string|max:200',
            'content' => 'nullable|string',
            'summary' => 'nullable|string|max:500',
            'keywords' => 'nullable|string|max:255',
            'image' => 'nullable|string|max:5000',
            'author' => 'nullable|string|max:50',
            'source' => 'nullable|string|max:100',
            'publish_at' => 'nullable|date',
            'sort' => 'integer|min:0',
            'channel' => 'nullable|string|max:255',
            'recommend' => 'nullable|string|max:255',
            'status' => 'integer|in:0,1,2',
            'extension' => 'nullable|array',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => '所属分类',
            'title' => '标题',
            'content' => '内容',
            'summary' => '摘要',
            'keywords' => '关键词',
            'image' => '封面图',
            'author' => '作者',
            'source' => '来源',
            'publish_at' => '发布时间',
            'sort' => '排序',
            'channel' => '渠道',
            'recommend' => '推荐位',
            'status' => '状态',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => '请选择所属分类',
            'category_id.exists' => '所属分类不存在',
            'title.required' => '请输入标题',
            'title.max' => '标题不能超过200个字符',
            'summary.max' => '摘要不能超过500个字符',
            'keywords.max' => '关键词不能超过255个字符',
            'image.max' => '封面图地址总长度不能超过5000个字符',
            'author.max' => '作者不能超过50个字符',
            'source.max' => '来源不能超过100个字符',
            'publish_at.date' => '发布时间格式无效',
            'sort.min' => '排序值不能小于0',
            'channel.max' => '渠道总长度不能超过255个字符',
            'recommend.max' => '推荐位总长度不能超过255个字符',
            'status.in' => '状态值无效',
        ];
    }
}
