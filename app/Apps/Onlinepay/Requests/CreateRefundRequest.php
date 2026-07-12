<?php

namespace App\Apps\Onlinepay\Requests;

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
            'order_id' => 'required|integer',
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
            'out_refund_no' => 'nullable|string|max:128',
        ];
    }
}
