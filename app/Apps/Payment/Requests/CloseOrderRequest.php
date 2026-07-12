<?php

namespace App\Apps\Payment\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.out_trade_no' => 'required|string|max:128',
        ];
    }

    public function messages(): array
    {
        return [
            'data.out_trade_no.required' => '商户订单号不能为空',
            'data.out_trade_no.max' => '商户订单号最长128个字符',
        ];
    }
}
