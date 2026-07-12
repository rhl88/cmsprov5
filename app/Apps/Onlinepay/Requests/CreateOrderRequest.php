<?php

namespace App\Apps\Onlinepay\Requests;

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
            'out_trade_no' => 'required|string|max:128',
            'channel' => 'required|in:wechat,alipay,qqpay,unionpay',
            'pay_method' => 'required|in:native,h5,jsapi,app,page,wap,facetoface',
            'subject' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'body' => 'nullable|string',
            'notify_url' => 'nullable|url|max:500',
            'callback_url' => 'nullable|url|max:500',
            'client_ip' => 'nullable|ip',
            'openid' => 'nullable|string',
        ];
    }
}
