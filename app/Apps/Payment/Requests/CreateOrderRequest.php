<?php

namespace App\Apps\Payment\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.out_trade_no' => 'required|string|max:128',
            'data.amount' => 'required|numeric|gt:0',
            'data.pay_method' => 'required|string|max:30',
            'data.subject' => 'required|string|max:255',
            'data.body' => 'nullable|string',
            'data.notify_url' => 'nullable|url|max:500',
            'data.callback_url' => 'nullable|url|max:500',
            'data.client_ip' => 'nullable|ip|max:45',
        ];
    }

    public function messages(): array
    {
        return [
            'data.out_trade_no.required' => '商户订单号不能为空',
            'data.out_trade_no.max' => '商户订单号最长128个字符',
            'data.amount.required' => '订单金额不能为空',
            'data.amount.numeric' => '订单金额必须为数字',
            'data.amount.gt' => '订单金额必须大于0',
            'data.pay_method.required' => '支付方式不能为空',
            'data.pay_method.max' => '支付方式最长30个字符',
            'data.subject.required' => '订单标题不能为空',
            'data.subject.max' => '订单标题最长255个字符',
            'data.notify_url.url' => '异步通知地址格式不正确',
            'data.notify_url.max' => '异步通知地址最长500个字符',
            'data.callback_url.url' => '同步回调地址格式不正确',
            'data.callback_url.max' => '同步回调地址最长500个字符',
            'data.client_ip.ip' => '客户端IP格式不正确',
            'data.client_ip.max' => '客户端IP最长45个字符',
        ];
    }
}
