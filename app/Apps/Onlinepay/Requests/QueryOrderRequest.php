<?php

namespace App\Apps\Onlinepay\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QueryOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_no' => 'required|string|max:128',
        ];
    }
}
