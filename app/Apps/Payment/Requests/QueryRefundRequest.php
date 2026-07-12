<?php

namespace App\Apps\Payment\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QueryRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.out_refund_no' => 'required|string|max:128',
        ];
    }

    public function messages(): array
    {
        return [
            'data.out_refund_no.required' => '商户退款单号不能为空',
            'data.out_refund_no.max' => '商户退款单号最长128个字符',
        ];
    }
}
