<?php

namespace App\Apps\Payment\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.out_trade_no' => 'required|string|max:128',
            'data.out_refund_no' => 'required|string|max:128',
            'data.refund_amount' => 'required|numeric|gt:0',
            'data.reason' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'data.out_trade_no.required' => '商户订单号不能为空',
            'data.out_trade_no.max' => '商户订单号最长128个字符',
            'data.out_refund_no.required' => '商户退款单号不能为空',
            'data.out_refund_no.max' => '商户退款单号最长128个字符',
            'data.refund_amount.required' => '退款金额不能为空',
            'data.refund_amount.numeric' => '退款金额必须为数字',
            'data.refund_amount.gt' => '退款金额必须大于0',
            'data.reason.max' => '退款原因最长500个字符',
        ];
    }
}
